<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\EncryptedString;
use App\Collections\ParticipantsCollection;
use App\Enums\DeliveryStatus;
use App\Exceptions\DrawEnded;
use App\Facades\DrawCrypt;
use App\Jobs\ChangeOrganizerEmail;
use Carbon\CarbonImmutable;
use Database\Factories\DrawFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;
use LogicException;
use STS\Metrics\Facades\Metrics;
use STS\Metrics\Metric;

/**
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property string $mail_title
 * @property string $mail_body
 * @property string $organizer_name
 * @property string $organizer_email
 * @property bool|null $next_solvable null: not computed yet (ComputeNextSolvable)
 * @property string|null $location where the gifts are exchanged, optional
 * @property string|null $budget per gift, in euros, optional
 * @property CarbonImmutable|null $targets_revealed_at
 * @property-read CarbonImmutable $deleted_at
 * @property CarbonImmutable|null $organizer_received_at
 * @property int|null $organizer_participant_id
 * @property bool|null $organizer_participates null on draws made before it was added
 * @property-read Participant|null $organizer
 * @property-read Mail|null $mail organizer recap, tracked like the target emails
 * @property-read bool $expired
 * @property-read CarbonImmutable $ends_at
 * @property-read string $metricId
 * @property-read ParticipantsCollection $participants
 * @property-read ParticipantsCollection $withdrawnParticipants
 * @property list<string>|null $refused_emails
 * @property int|null $max_participants
 * @property int $link_version raised to replace the links of the panel (see OrganizerEditor::correct)
 * @property string|null $pending_organizer_email address asked for on /fix, for later (see ChangeOrganizerEmail)
 * @property CarbonImmutable|null $pending_organizer_email_at
 */
#[Fillable(['mail_title', 'mail_body', 'expires_at', 'next_solvable', 'organizer_name', 'organizer_email', 'organizer_participant_id', 'location', 'budget'])]
final class Draw extends Model
{
    /** @use HasFactory<DrawFactory> */
    use HasFactory;

    use HashId {
        resolveRouteBinding as private baseResolver;
    }
    use HasTrackedMail;
    use Notifiable;
    use Prunable;

    // Remove everything N months after the expiration_date
    public const int MONTHS_BEFORE_DELETION = 1;

    // Currency of the budget per gift (ISO 4217), as asked by the form ("en €")
    public const string BUDGET_CURRENCY = 'EUR';

    /** @var array<string, mixed> */
    protected $attributes = ['link_version' => 0];

    /** @param array{touch?: bool|null} $options */
    public function save(array $options = []): bool
    {
        $this->expires_at ??= Date::now()->startOfDay()->addDays(7);

        return parent::save($options);
    }

    /**
     * Get the prunable model query.
     */
    /** @return Builder<self> */
    public function prunable(): Builder
    {
        $lastEvent = Date::now()->subMonthsNoOverflow(self::MONTHS_BEFORE_DELETION);
        // The last day of a month is also the one announced for the days this month doesn't have (deletedAt):
        // 2027-02-28 for an event on 2027-01-29, 30 or 31
        if (Date::now()->isLastOfMonth()) {
            $lastEvent = $lastEvent->endOfMonth();
        }

        return self::query()->where('expires_at', '<=', $lastEvent);
    }

    // Those taking part: the ones who withdrew are kept aside (withdrawnParticipants)
    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->whereNull('withdrawn_at');
    }

    // Withdrew from their page: out of the pairs, kept for the organizer to bring them back (see ParticipantsEditor)
    /** @return HasMany<Participant, $this> */
    public function withdrawnParticipants(): HasMany
    {
        return $this->hasMany(Participant::class)->whereNotNull('withdrawn_at');
    }

    // In the address of the panel and of each of its actions, so that none is forgotten. The version only shows once
    // raised: the links sent before it was added have none
    public function getRouteKey(): string
    {
        return $this->hash.($this->link_version === 0 ? '' : '-'.$this->link_version);
    }

    /**
     * Whatever the version of the link: RefuseReplacedLink has a better answer than "not found", and the commands take any
     *
     * @param  mixed  $value
     * @param  ?string  $field
     */
    public function resolveRouteBinding($value, $field = null): self
    {
        /** @var self $draw */
        $draw = $this->baseResolver(is_string($value) ? explode('-', $value)[0] : $value, $field);

        return $draw;
    }

    public function isCurrentLink(Request $link): bool
    {
        return $link->route()?->originalParameter('draw') === $this->getRouteKey();
    }

    // The organizer panel, signed, with the draw secret in the hash: the link of the organizer's emails
    public function panelUrl(): string
    {
        return URL::signedRoute('organizerPanel', ['draw' => $this]).'#'.base64_encode(DrawCrypt::getSecret());
    }

    // Private channel (see BroadcastAuthController), named after a secret so it isn't guessable from the hash either
    public function broadcastChannel(): string
    {
        return 'draw.'.hash_hmac('sha256', 'draw.'.$this->id, config()->string('app.key'));
    }

    // The organizer recap's delivery: without one (an organizer who doesn't take part), nothing tells /fix it arrived.
    // Draws made before the recap was tracked have no mail yet
    public function recapMail(): Mail
    {
        if (! $this->mail instanceof Mail) {
            $this->mail()->save(new Mail);
            $this->load('mail');
        }

        return $this->mail ?? throw new LogicException('Recap mail not saved');
    }

    /** @return array<string, string> */
    public function routeNotificationForMail(): array
    {
        return [$this->organizer_email => $this->organizer_name];
    }

    public function createMetric(string $name): Metric
    {
        return Metrics::create($name)
            ->setTags([
                'draw' => $this->metricId,
            ]);
    }

    // The event name, as the mail title: {SANTA} and {TARGET} are those of the participant reading it, and left out
    // for the organizer (no participant)
    public function title(?Participant $santa = null): string
    {
        if ($santa instanceof Participant) {
            return str_ireplace(['{SANTA}', '{TARGET}'], [$santa->name, $santa->target->name], $this->mail_title);
        }

        $title = str_ireplace(['{SANTA}', '{TARGET}'], '', $this->mail_title);

        return mb_trim((string) preg_replace('/\s+/u', ' ', $title), " \t\n\r\0\x0B,;:-");
    }

    // Participants and exclusions, reusable to prefill the form next time (organizer panel + recap email)
    public function initialCsv(): string
    {
        return $this->participants->toCsv();
    }

    public function initialCsvName(): string
    {
        return 'secretsanta_'.$this->expires_at->isoFormat('YYYY-MM-DD').'_init.csv';
    }

    // Like a participant opening their dearSanta page, opening the panel proves the organizer got their email
    public function organizerReceived(): bool
    {
        return $this->organizer_received_at !== null
            || $this->mail?->delivery_status === DeliveryStatus::Read
            || $this->organizer?->mail->delivery_status === DeliveryStatus::Read;
    }

    public function requestOrganizerEmail(string $email): void
    {
        $this->pending_organizer_email = $email;
        $this->pending_organizer_email_at = Date::now();
        $this->save();
    }

    // Whoever reads the current address still has time to open the panel (see ChangeOrganizerEmail)
    public function organizerEmailWaits(): bool
    {
        return $this->pending_organizer_email_at?->addMinutes(ChangeOrganizerEmail::DELAY_MINUTES)->isFuture() ?? false;
    }

    public function clearPendingOrganizerEmail(): void
    {
        $this->pending_organizer_email = null;
        $this->pending_organizer_email_at = null;
    }

    // Addresses that reported the target email ("not me" / "not taking part") can't be used again in this draw,
    // even after removing and re-adding the person: only an HMAC is kept, the address itself is purged with the participant
    public function refusesEmail(string $email): bool
    {
        return array_intersect($this->emailFingerprints($email), $this->refused_emails ?? []) !== [];
    }

    public function refuseEmail(string $email, bool $refused = true): void
    {
        $fingerprints = array_diff($this->refused_emails ?? [], $this->emailFingerprints($email));
        $this->refused_emails = array_values($refused ? [...$fingerprints, $this->emailFingerprints($email)[0]] : $fingerprints);
        $this->save();
    }

    /** The default limit, unless the draw was created with an administrator link (ParticipantLimit) */
    public function maxParticipants(): int
    {
        return $this->max_participants ?? config()->integer('app.max_participants');
    }

    // Rendered as expired: true, for the page to switch to "over" (see DrawEnded)
    public function abortIfExpired(): void
    {
        throw_if($this->expired, DrawEnded::class);
    }

    // Once the event is over the organizer sees every target, no need to reveal them
    public function targetsVisible(): bool
    {
        return $this->expired || $this->targets_revealed_at !== null;
    }

    protected static function booted(): void
    {
        self::deleting(function (self $draw): void {
            // Including the ones who withdrew
            $draw->hasMany(Participant::class)->lazy()->each(fn (Participant $participant): ?bool => $participant->delete());
        });
    }

    protected function getHashConnection(): string
    {
        return 'draw';
    }

    // The participant who organized the draw, null when the organizer doesn't take part
    // (still the first participant in the form and the panel, see DrawFormHandler)
    /** @return Attribute<Participant|null, never> */
    protected function organizer(): Attribute
    {
        return Attribute::make(get: function (): ?Participant {
            if ($this->organizer_participant_id !== null) {
                return $this->participants->firstWhere('id', $this->organizer_participant_id);
            }

            // Newer draws record it: an organizer outside the draw, even sharing a participant's email
            if ($this->organizer_participates !== null) {
                return null;
            }

            // Draws made before organizer_participant_id: the first participant, with the organizer's email
            // (can go once they are all pruned, a year and MONTHS_BEFORE_DELETION after the column was added)
            $first = $this->participants->first();

            return $first !== null && $first->email === $this->organizer_email ? $first : null;
        });
    }

    // expires_at is the event day: the draw stays open all day long (late fixes) and ends the next midnight.
    // Computed at each reading: Laravel would keep the first one, and the organizer may move the event since
    /** @return Attribute<CarbonImmutable, never> */
    protected function endsAt(): Attribute
    {
        return Attribute::make(get: fn (): CarbonImmutable => $this->expires_at->startOfDay()->addDay())->withoutObjectCaching();
    }

    /** @return Attribute<bool, never> */
    protected function expired(): Attribute
    {
        return Attribute::make(get: fn (): bool => ! $this->ends_at->isFuture());
    }

    /** @return Attribute<CarbonImmutable, never> */
    protected function deletedAt(): Attribute
    {
        return Attribute::make(get: fn (): CarbonImmutable => $this->expires_at->addMonthsNoOverflow(self::MONTHS_BEFORE_DELETION));
    }

    /** @return Attribute<string, never> */
    protected function metricId(): Attribute
    {
        return Attribute::make(get: fn (): string => hash('xxh32', (string) $this->created_at, false, ['seed' => $this->id]));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'targets_revealed_at' => 'immutable_datetime',
            'organizer_received_at' => 'immutable_datetime',
            'mail_title' => EncryptedString::class,
            'mail_body' => EncryptedString::class,
            'next_solvable' => 'boolean',
            'organizer_participates' => 'boolean',
            'max_participants' => 'integer',
            'refused_emails' => 'array',
            'organizer_name' => EncryptedString::class,
            'organizer_email' => EncryptedString::class,
            'pending_organizer_email' => EncryptedString::class,
            'pending_organizer_email_at' => 'immutable_datetime',
            'location' => EncryptedString::class,
            'budget' => EncryptedString::class,
        ];
    }

    // One per key, current first: an address refused before an APP_KEY rotation stays refused (APP_PREVIOUS_KEYS)
    /** @return non-empty-list<string> */
    private function emailFingerprints(string $email): array
    {
        $keys = [config()->string('app.key'), ...array_filter(config()->array('app.previous_keys'), is_string(...))];

        return array_values(array_map(fn (string $key): string => hash_hmac('sha256', mb_strtolower(mb_trim($email)), $key.$this->id), $keys));
    }
}
