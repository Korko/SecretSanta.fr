<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\OrganizerChangeEmailRequest;
use App\Http\Requests\OrganizerChangeNameRequest;
use App\Models\Draw;
use App\Models\Participant;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetRenamed;
use App\Services\ParticipantsEditor;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class OrganizerController extends Controller
{
    public function view(Draw $draw): Response
    {
        return response()->view('organizer', [
            'draw' => $draw->hash,
            // Taking part, the organizer's participant page is part of their panel, until the event is over
            // like the participant pages (see Participant::resolveRouteBinding)
            'participantRoutes' => $draw->organizer instanceof Participant && ! $draw->expired ? DearSantaController::routes($draw->organizer) : null,
        ]);
    }

    public function fetch(Draw $draw): JsonResponse
    {
        // Loaded at once: right after a change of participants (changeParticipants), the draw's previous
        // copies of them are gone and models are strict about lazy loading
        $draw->load('participants.mail');
        // Whether each one wrote to their santa: never who received it (that would give the pairs away)
        $draw->participants->loadExists('dearSantas');

        if ($draw->organizer_received_at === null) {
            $draw->organizer_received_at = now();
            $draw->save();
        }

        // The organizer got the panel link in their target email when taking part, in the recap otherwise:
        // opening the panel proves they received it
        ($draw->organizer->mail ?? $draw->recapMail())->markAsRead();

        return response()->json([
            'draw' => $draw->hash,
            'title' => $draw->title(),
            'organizerName' => $draw->organizer_name,
            'channel' => $draw->broadcastChannel(),
            'channelAuthUrl' => URL::signedRoute('organizerPanel.broadcastAuth', ['draw' => $draw]),
            'expires_at' => $draw->expires_at->toDateString(), // event day, whatever the browser timezone
            'ends_at' => $draw->ends_at, // the instant it expires, so the browser agrees with the server
            'deleted_at' => $draw->deleted_at->toDateString(),
            'location' => $draw->location,
            'budget' => $draw->budget,
            'drawn_at' => $draw->created_at,
            'participants' => $draw->participants->load('mail')->mapWithKeys(fn ($participant): array => [
                $participant->hash => $participant->only([
                    'hash', 'name', 'email', 'mail', 'report',
                ]) + ['wrote_to_santa' => (bool) $participant->dear_santas_exists],
            ]),
            'changeEmailUrls' => $draw->participants->mapWithKeys(fn ($participant): array => [
                $participant->hash => URL::signedRoute('organizerPanel.changeEmail', [
                    'draw' => $draw, 'participant' => $participant,
                ]),
            ]),
            'changeNameUrls' => $draw->participants->mapWithKeys(fn ($participant): array => [
                $participant->hash => URL::signedRoute('organizerPanel.changeName', [
                    'draw' => $draw, 'participant' => $participant,
                ]),
            ]),
            // Withdrew from their page: the organizer can bring them back (restore)
            'withdrawn' => $draw->withdrawnParticipants->map(fn (Participant $participant): array => $participant->only(['hash', 'name', 'email', 'withdrawn_at']))->values(),
            'finalCsvAvailable' => $draw->next_solvable,
            // The panel greys "add" out at the limit (the server refuses it anyway)
            'maxParticipants' => $draw->maxParticipants(),
            'contact' => config()->string('app.email'),
            'targetsRevealedAt' => $draw->targets_revealed_at,
            'targets' => $draw->targetsVisible() ? $this->targets($draw) : null,
        ]);
    }

    // Irreversible and visible to participants (see DearSantaController::fetch)
    public function revealTargets(Draw $draw): JsonResponse
    {
        if ($draw->targets_revealed_at === null) {
            $draw->targets_revealed_at = now();
            $draw->save();

            $draw->createMetric('targets_revealed');
        }

        return response()->json([
            'targetsRevealedAt' => $draw->targets_revealed_at,
            'targets' => $this->targets($draw),
        ]);
    }

    // Organizers often mistype the date or the event moves: it drives expiration (final recap) and deletion
    public function changeDate(Request $request, Draw $draw): JsonResponse
    {
        $draw->abortIfExpired();

        $request->validate([
            'expires_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:tomorrow', 'before:+1year'],
        ], [
            'expires_at.required' => __('validation.custom.randomform.expiration.required'),
            'expires_at.after_or_equal' => __('validation.custom.randomform.expiration.min'),
            'expires_at.before' => __('validation.custom.randomform.expiration.max'),
            'expires_at.date_format' => __('validation.custom.randomform.expiration.format'),
        ]);

        $draw->expires_at = CarbonImmutable::parse($request->string('expires_at')->value());
        $draw->save();

        return response()->json([
            'expires_at' => $draw->expires_at->toDateString(), // event day, whatever the browser timezone
            'ends_at' => $draw->ends_at,
            'deleted_at' => $draw->deleted_at->toDateString(),
        ]);
    }

    // "Le jour J": like the date, the place or the budget may change after the draw. Not sent again to the participants
    public function changeEventDetails(Request $request, Draw $draw): JsonResponse
    {
        $draw->abortIfExpired();

        $request->validate([
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'budget' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
        ], [
            'location.max' => __('validation.custom.randomform.location.max'),
            'budget.numeric' => __('validation.custom.randomform.budget.format'),
            'budget.min' => __('validation.custom.randomform.budget.format'),
            'budget.max' => __('validation.custom.randomform.budget.max'),
        ]);

        foreach (['location', 'budget'] as $field) {
            if ($request->has($field)) {
                $value = mb_trim($request->string($field)->value());
                $draw->{$field} = $value === '' ? null : $value;
            }
        }

        $draw->save();

        return response()->json([
            'location' => $draw->location,
            'budget' => $draw->budget,
        ]);
    }

    public function fetchState(Draw $draw): JsonResponse
    {
        return response()->json([
            'expired' => $draw->expired,
            'finalCsvAvailable' => $draw->next_solvable,
            'targets' => $draw->targetsVisible() ? $this->targets($draw) : null,
            'participants' => $draw->participants->load('mail')->mapWithKeys(fn ($participant): array => [$participant->hash => $participant->only(['hash', 'mail'])]),
        ]);
    }

    public function changeEmail(OrganizerChangeEmailRequest $request, Draw $draw, Participant $participant): JsonResponse
    {
        throw_if($draw->refusesEmail($request->string('email')->toString()), ValidationException::withMessages(['email' => trans('organizer.report.refused_email')]));

        $email = $request->string('email')->toString();
        if ($participant->email === $email) {
            $message = trans('message.sent');

            $participant->createMetric('resend_email')->addTag('by', 'organizer');
        } else {
            // The organizer fixing their own address: keep the draw in sync (recap in their target email, /fix).
            // Their links are those of this panel
            if ($participant->isOrganizer()) {
                $participant->draw->organizer_email = $email;
                $participant->draw->save();
            } else {
                $participant->replaceLink();
            }

            $participant->email = $email;
            $participant->report = null; // a fixed address answers a "not me" report
            $participant->save();

            $participant->createMetric('change_email');

            $message = trans('organizer.up_and_sent');
        }

        $participant->mail->markAsCreated();

        // A single email, with the recap of what their target wrote or was given: a new address never got it
        $participant->notify(new TargetDrawn);

        return response()->json([
            'message' => $message, 'participant' => $participant->only(['hash', 'mail']),
        ]);
    }

    // A typo or a nickname: same person, same pairs. Their santa is told the new name to look for
    public function changeName(OrganizerChangeNameRequest $request, Draw $draw, Participant $participant): JsonResponse
    {
        // An ended draw never gets here: its participants can't be bound (see the route's missing())
        $name = mb_trim($request->string('name')->toString());
        throw_if(
            $draw->participants->contains(fn (Participant $other): bool => $other->isNot($participant) && $other->name === $name),
            ValidationException::withMessages(['name' => trans('validation.custom.randomform.participant.name.distinct')])
        );

        $oldName = $participant->name;
        if ($oldName !== $name) {
            // The organizer taking part: keep the draw in sync (shown to participants, recap greeting)
            if ($participant->isOrganizer()) {
                $draw->organizer_name = $name;
                $draw->save();
            }

            $participant->name = $name;
            $participant->save();

            $participant->santa->notify(new TargetRenamed($oldName, $name));
            $participant->createMetric('change_name');
        }

        return response()->json([
            'message' => trans('organizer.renamed'),
            'participant' => $participant->only(['hash', 'name']),
        ]);
    }

    // One button (a single change) or the "several at once" mode: either way, each santa gets at most one email
    public function changeParticipants(Request $request, Draw $draw): JsonResponse
    {
        $draw->abortIfExpired();

        $names = $draw->participants->pluck('name')->all();
        $hashes = $draw->participants->pluck('hash')->all();
        // Before the rules, which check each one: a second or more of work when there are thousands of them
        throw_if(max(count($request->array('add')), count($request->array('remove'))) > max($draw->maxParticipants(), count($hashes)), ValidationException::withMessages([
            'participants' => trans('validation.custom.randomform.participants.max', ['max' => $draw->maxParticipants(), 'email' => config()->string('app.email')]),
        ]));
        $request->validate([
            'remove' => ['array'],
            'remove.*' => ['distinct', Rule::in($hashes)],
            'add' => ['array'],
            'force' => ['boolean'],
            'add.*.name' => ['required', 'string', 'max:255', 'distinct', Rule::notIn($names)],
            'add.*.email' => ['required', 'email', function (string $attribute, mixed $value, Closure $fail) use ($draw): void {
                if (is_string($value) && $draw->refusesEmail($value)) {
                    $fail(trans('organizer.report.refused_email'));
                }
            }],
        ], [
            'add.*.name.required' => __('validation.custom.randomform.participant.name.required'),
            'add.*.name.distinct' => __('validation.custom.randomform.participant.name.distinct'),
            'add.*.name.not_in' => __('validation.custom.randomform.participant.name.distinct'),
            'add.*.email.required' => __('validation.custom.randomform.participant.email.required'),
            'add.*.email.email' => __('validation.custom.randomform.participant.email.format'),
        ]);

        $remove = $draw->participants->whereIn('hash', $request->array('remove'))->values()->all();
        /** @var list<array{name: string, email: string}> $add validated above */
        $add = array_values($request->array('add'));
        new ParticipantsEditor($draw, ignoreExclusions: $request->boolean('force'))->apply($remove, $add);

        $draw->createMetric('participants_changed')
            ->addExtra('added', count($add))
            ->addExtra('removed', count($remove));

        return $this->fetch($draw->refresh());
    }

    // Someone who withdrew from their page, back in the draw: at a fixed address when someone else had got their
    // email and withdrawn in their place. Like an addition: a santa changes target, they get theirs by email
    public function restore(Request $request, Draw $draw): JsonResponse
    {
        $draw->abortIfExpired();

        $request->validate([
            'participant' => ['required', Rule::in($draw->withdrawnParticipants->pluck('hash')->all())],
            'email' => ['required', 'email', function (string $attribute, mixed $value, Closure $fail) use ($draw): void {
                if (is_string($value) && $draw->refusesEmail($value)) {
                    $fail(trans('organizer.report.refused_email'));
                }
            }],
            'force' => ['boolean'],
        ], [
            'email.required' => __('validation.custom.organizer.email.required'),
            'email.email' => __('validation.custom.organizer.email.format'),
        ]);

        /** @var Participant $participant validated above */
        $participant = $draw->withdrawnParticipants->firstWhere('hash', $request->string('participant')->toString());
        // Someone with the same name may have been added since
        throw_if(
            $draw->participants->contains(fn (Participant $other): bool => $other->name === $participant->name),
            ValidationException::withMessages(['participant' => trans('validation.custom.randomform.participant.name.distinct')])
        );

        DB::transaction(function () use ($request, $draw, $participant): void {
            $email = $request->string('email')->trim()->toString();
            if ($participant->email !== $email) {
                $participant->replaceLink();
            }

            $participant->email = $email;
            $participant->report = null;
            $participant->save();
            $participant->mail->markAsCreated();

            new ParticipantsEditor($draw, ignoreExclusions: $request->boolean('force'))->apply([], [], [$participant]);
        });

        $participant->createMetric('restore');

        return $this->fetch($draw->refresh());
    }

    public function csvInit(Draw $draw): Response
    {
        $draw->createMetric('csv_initial_download');

        return response(
            $draw->initialCsv(),
            200, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function csvFinal(Draw $draw): Response
    {
        abort_unless($draw->targetsVisible(), 403, Lang::get('error.expired'));
        // Not computed yet (null): left to the background job, the panel offers the button once it is known
        abort_unless($draw->next_solvable === true, 404, Lang::get('error.solvable'));

        $draw->createMetric('csv_final_download');

        return response(
            $draw->participants->appendTargetToExclusions()->toCsv(),
            200, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function delete(Request $request, Draw $draw): JsonResponse
    {
        // A signature doesn't cover the method: the link which reads the panel, at the same address, would delete too, and it never
        // expires. Only the query is signed: a deadline sent elsewhere proves nothing
        throw_unless($request->query->has('expires'), InvalidSignatureException::class);

        $draw->delete();

        $draw->createMetric('delete');

        return response()->json([
            'message' => trans('organizer.deleted'),
        ]);
    }

    /** @return array<string, string> participant hash => target name */
    private function targets(Draw $draw): array
    {
        return $draw->participants->load('target')->mapWithKeys(fn (Participant $participant): array => [
            // @phpstan-ignore nullsafe.neverNull (no target yet while participants are being edited)
            $participant->hash => $participant->target?->name,
        ])->all();
    }
}
