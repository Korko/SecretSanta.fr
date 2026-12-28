<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TrackingState;
use App\Http\Requests\FixFromSameBrowserRequest;
use App\Http\Requests\FixOrganizerRequest;
use App\Models\Draw;
use App\Models\DrawTracking;
use App\Notifications\OrganizerEmailChanged;
use App\Notifications\OrganizerLinkReplaced;
use App\Services\OrganizerEditor;
use App\Services\URLParser;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

final class FixOrganizerController extends Controller
{
    public const int LOCK_MINUTES = 10;

    // From the browser that made the draw, how long whoever opened the panel is taken for someone else
    public const int SAME_BROWSER_MINUTES = 60;

    public static function noDraw(): ValidationException
    {
        return ValidationException::withMessages(['email' => trans('error.fixOrganizer.drawNotFoundOrExpired')]);
    }

    public function view(): Response
    {
        return response()->view('fixOrganizer', [
            'fixUrl' => URL::route('fixOrganizer.handle'),
        ]);
    }

    public function handle(FixOrganizerRequest $request): JsonResponse
    {
        $url = $request->string('url')->toString();
        $parser = resolve(URLParser::class);
        $notFound = ValidationException::withMessages(['url' => trans('error.fixOrganizer.drawNotFoundOrExpired')]);

        // A link without its secret (after #) or its signature, unknown, removed, or of a draw that ended
        throw_unless($parser->setSecretFromUrl($url) && $parser->hasValidSignature($url), $notFound);
        $participant = $parser->participant($url) ?? throw $notFound;
        throw_unless($participant->isCurrentLink(Request::create($url)), ValidationException::withMessages(['url' => trans('404.replaced.body')]));
        $draw = $participant->draw;

        try {
            // A wrong secret in the link can't decrypt the draw
            $organizerEmail = $draw->organizer_email;
            // @phpstan-ignore catch.neverThrown (reading an encrypted attribute decrypts it)
        } catch (DecryptException) {
            throw $notFound;
        }

        // Right after the draw, the organizer hasn't had time to open their email yet: a participant could redirect
        // it before anything proves it works. The message gives no unlock time on purpose
        throw_if($draw->created_at?->isAfter(Date::now()->subMinutes(self::LOCK_MINUTES)) ?? false, ValidationException::withMessages([
            'email' => trans('error.fixOrganizer.tooEarly', ['minutes' => self::LOCK_MINUTES]),
        ]));

        $email = $request->string('email')->toString();
        // The address already given: nothing to fix, the organizer only asks for their emails again
        $sameEmail = $email === $organizerEmail;

        // Only for an address that never worked: otherwise anyone with a dearSanta link could take the panel over
        throw_if(! $sameEmail && $draw->organizerReceived(), ValidationException::withMessages(['email' => trans('error.fixOrganizer.alreadyReceived')]));

        throw_if(levenshtein($email, $organizerEmail) > 3, ValidationException::withMessages(['email' => trans('error.fixOrganizer.distanceEmailTooBig')]));

        // All or nothing: the emails only go once everything is saved (queued after the commit)
        return DB::transaction(function () use ($draw, $organizerEmail, $email, $sameEmail): JsonResponse {
            $this->waitBeforeResending($draw);

            if ($sameEmail) {
                return $this->sendAgain($draw);
            }

            Notification::route('mail', [$organizerEmail => $draw->organizer_name])
                ->notify(new OrganizerEmailChanged($draw, $email));

            $organizer = $draw->organizer;

            $draw->organizer_email = $email;
            $draw->save();

            if ($organizer !== null) {
                $organizer->email = $email;
                $organizer->save();
            }

            new OrganizerEditor($draw)->send();

            return $this->sent($draw, trans('common.notify.fixed_organizer'));
        });
    }

    // From the browser that made the draw: nobody else was given the token of its tracking. Without the link of a
    // participant then, at once and to any address. The panel sent to the previous one stops opening
    public function fromSameBrowser(FixFromSameBrowserRequest $request, DrawTracking $tracking): JsonResponse
    {
        abort_unless($tracking->checkToken($request->header('X-TRACKING-TOKEN')), 403);

        throw_if($tracking->state === TrackingState::Pending, ValidationException::withMessages(['email' => trans('form.k.solving')]));

        $email = $request->string('email')->toString();

        return DB::transaction(function () use ($tracking, $email): JsonResponse {
            // One correction at a time
            $draw = $tracking->draw()->lockForUpdate()->first();
            // It failed, or is over. A draw that was deleted is gone with its tracking (see the route)
            throw_if(! $draw instanceof Draw || $draw->expired, self::noDraw());

            if ($email === $draw->organizer_email) {
                $this->waitBeforeResending($draw);

                return $this->sendAgain($draw);
            }

            // Whoever got the email at a wrong address may have opened the panel. Later on, it is more likely the
            // organizer, who has it to change their address
            $recent = $draw->created_at?->isAfter(Date::now()->subMinutes(self::SAME_BROWSER_MINUTES)) ?? false;
            throw_if(! $recent && $draw->organizerReceived(), ValidationException::withMessages(['email' => trans('error.fixOrganizer.alreadyReceived')]));

            throw_if($draw->refusesEmail($email), ValidationException::withMessages(['email' => trans('organizer.report.refused_email')]));

            Notification::route('mail', [$draw->organizer_email => $draw->organizer_name])
                ->notify(new OrganizerLinkReplaced($draw->id, $draw->organizer_name));

            $editor = new OrganizerEditor($draw);
            $editor->correct($email);
            $editor->send();

            return $this->sent($draw, trans('common.notify.fixed_organizer'));
        });
    }

    private function waitBeforeResending(Draw $draw): void
    {
        // The organizer's own email: their target email when taking part, else the recap
        $mail = $draw->organizer->mail ?? $draw->recapMail();
        throw_if(($mail->updated_at?->diffInSeconds(Date::now()) ?? PHP_INT_MAX) <= config('mail.resend_delay'), ValidationException::withMessages([
            'email' => trans('error.fixOrganizer.resendDelayTooShort'),
        ]));
    }

    private function sendAgain(Draw $draw): JsonResponse
    {
        // Sending again resets the delivery statuses: keep the proof of reception, it locks /fix
        if ($draw->organizer_received_at === null && $draw->organizerReceived()) {
            $draw->organizer_received_at = Date::now();
            $draw->save();
        }

        new OrganizerEditor($draw)->send();

        return $this->sent($draw, trans('common.notify.resent_organizer'));
    }

    private function sent(Draw $draw, string $title): JsonResponse
    {
        return response()->json([
            'title' => $title,
            'message' => trans('message.fixedOrganizer', ['email' => $draw->organizer_email]),
        ]);
    }
}
