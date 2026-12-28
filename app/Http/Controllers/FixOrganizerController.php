<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BounceReason;
use App\Enums\DeliveryStatus;
use App\Enums\TrackingState;
use App\Http\Requests\FixFromSameBrowserRequest;
use App\Http\Requests\FixOrganizerRequest;
use App\Jobs\ChangeOrganizerEmail;
use App\Models\Draw;
use App\Models\DrawTracking;
use App\Models\Mail;
use App\Notifications\OrganizerEmailChanged;
use App\Notifications\OrganizerLinkReplaced;
use App\Services\OrganizerEditor;
use App\Services\URLParser;
use Carbon\CarbonImmutable;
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

        try {
            // A wrong secret in the link can't decrypt the draw
            $participant->draw->getAttribute('organizer_email');
        } catch (DecryptException) {
            throw $notFound;
        }

        $email = $request->string('email')->toString();

        // All or nothing: the emails only go once everything is saved (queued after the commit)
        return DB::transaction(function () use ($participant, $email, $notFound): JsonResponse {
            // One request at a time
            $draw = $participant->draw()->lockForUpdate()->first() ?? throw $notFound;

            // The address already given: nothing to fix, the organizer only asks for their emails again
            if ($email === $draw->organizer_email) {
                $this->waitBeforeResending($this->mail($draw)->updated_at);

                return $this->sendAgain($draw);
            }

            // Only for an address that never worked: otherwise anyone with a dearSanta link could take the panel over
            throw_if($draw->organizerReceived(), ValidationException::withMessages(['email' => trans('error.fixOrganizer.alreadyReceived')]));
            throw_if(levenshtein($email, $draw->organizer_email) > 3, ValidationException::withMessages(['email' => trans('error.fixOrganizer.distanceEmailTooBig')]));
            throw_if($draw->refusesEmail($email), ValidationException::withMessages(['email' => trans('organizer.report.refused_email')]));

            if ($this->reachedNobody($this->mail($draw))) {
                $editor = new OrganizerEditor($draw);
                $editor->change($email);
                $editor->send();

                return $this->sent($draw, trans('common.notify.fixed_organizer'));
            }

            // Nothing proves yet that the current address is wrong. Asked twice, it only waits once
            if (! $draw->organizerEmailWaits() || $email !== $draw->pending_organizer_email) {
                $this->waitBeforeResending($draw->pending_organizer_email_at);

                $draw->requestOrganizerEmail($email);
                Notification::route('mail', [$draw->organizer_email => $draw->organizer_name])
                    ->notify(new OrganizerEmailChanged($draw, $email));
                dispatch(new ChangeOrganizerEmail($draw->id));
            }

            return response()->json([
                'title' => trans('common.notify.fix_requested'),
                'message' => trans('message.fixOrganizerLater', ['email' => $email, 'minutes' => ChangeOrganizerEmail::DELAY_MINUTES]),
            ]);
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
                $this->waitBeforeResending($this->mail($draw)->updated_at);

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

    // The organizer's own email: their target email when taking part, else the recap
    private function mail(Draw $draw): Mail
    {
        return $draw->organizer->mail ?? $draw->recapMail();
    }

    // Its address does not exist, unless the bounce tells otherwise
    private function reachedNobody(Mail $mail): bool
    {
        return $mail->delivery_status === DeliveryStatus::Error
            && ! in_array($mail->bounce_reason, [BounceReason::MailboxFull, BounceReason::Refused], true);
    }

    private function waitBeforeResending(?CarbonImmutable $previous): void
    {
        throw_if(($previous?->diffInSeconds(Date::now()) ?? PHP_INT_MAX) <= config('mail.resend_delay'), ValidationException::withMessages([
            'email' => trans('error.fixOrganizer.resendDelayTooShort'),
        ]));
    }

    private function sendAgain(Draw $draw): JsonResponse
    {
        // Sending again resets the delivery statuses: keep the proof of reception, it locks /fix
        if ($draw->organizer_received_at === null && $draw->organizerReceived()) {
            $draw->organizer_received_at = Date::now();
        }

        // Whoever asked for another address meanwhile
        $draw->clearPendingOrganizerEmail();
        $draw->save();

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
