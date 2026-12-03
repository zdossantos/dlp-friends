<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Enums\VisitsVisibility;
use App\Enums\WebPushPreference;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int|null $discovery_min_age
 * @property int|null $discovery_max_age
 * @property int $discovery_min_common_interests
 * @property bool $discovery_cast_members_only
 * @property int $id
 * @property string $email
 * @property string|null $locale
 * @property VisitsVisibility $visits_visibility
 * @property bool $show_presence
 * @property bool $weekly_recap_messages
 * @property bool $weekly_recap_matches
 * @property bool $admin_new_member_alerts
 * @property Carbon|null $self_registered_at
 * @property Carbon|null $new_member_announced_at
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $birth_date
 * @property UserStatus $status
 * @property CarbonImmutable|null $deletion_requested_at
 * @property Carbon|null $last_active_at
 * @property-read int|null $age
 * @property string|null $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int $session_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Profile|null $profile
 * @property-read ProductOnboarding|null $productOnboarding
 * @property-read Collection<int, Role> $roles
 * @property-read Collection<int, Swipe> $sentSwipes
 * @property-read Collection<int, Swipe> $receivedSwipes
 * @property-read Collection<int, MemberMatch> $lowMatches
 * @property-read Collection<int, MemberMatch> $highMatches
 * @property-read Collection<int, Block> $blocksCreated
 * @property-read Collection<int, Block> $blocksReceived
 * @property-read Collection<int, Message> $authoredMessages
 * @property-read Collection<int, SocialAccount> $socialAccounts
 * @property-read Collection<int, TermsAcceptance> $termsAcceptances
 * @property-read Collection<int, Event> $organizedEvents
 * @property-read Collection<int, EventRegistration> $eventRegistrations
 * @property-read Collection<int, GroupChatMessage> $authoredGroupChatMessages
 * @property-read Collection<int, GroupChatRead> $groupChatReads
 * @property-read PartnerProfile|null $partnerProfile
 * @property-read PartnerNotificationPreference|null $partnerNotificationPreference
 * @property-read Collection<int, PartnerAnnouncementDelivery> $partnerAnnouncementDeliveries
 * @property-read Collection<int, RoleAudit> $roleAuditsAsActor
 * @property-read Collection<int, RoleAudit> $roleAuditsAsTarget
 * @property-read Collection<int, DatabaseNotification> $notifications
 * @property-read Collection<int, DatabaseNotification> $readNotifications
 * @property-read Collection<int, DatabaseNotification> $unreadNotifications
 */
#[Fillable(['email', 'locale', 'birth_date', 'password', 'show_presence'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'session_version'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @var array<string, mixed> */
    protected $attributes = ['session_version' => 0, 'visits_visibility' => 'hidden', 'admin_new_member_alerts' => true, 'weekly_recap_messages' => false, 'weekly_recap_matches' => false];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @return HasMany<Trip, $this> */
    public function organizedTrips(): HasMany
    {
        return $this->hasMany(Trip::class, 'organizer_user_id');
    }

    /** @return HasMany<TripRegistration, $this> */
    public function tripRegistrations(): HasMany
    {
        return $this->hasMany(TripRegistration::class);
    }

    /** @return HasMany<Visit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /** @return HasOne<Profile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /** @return HasOne<ProductOnboarding, $this> */
    public function productOnboarding(): HasOne
    {
        return $this->hasOne(ProductOnboarding::class);
    }

    /** @return HasMany<WebPushSubscription, $this> */
    public function webPushSubscriptions(): HasMany
    {
        return $this->hasMany(WebPushSubscription::class);
    }

    /** @return HasMany<NotificationPreference, $this> */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /** @return HasMany<Swipe, $this> */
    public function sentSwipes(): HasMany
    {
        return $this->hasMany(Swipe::class, 'actor_user_id');
    }

    /** @return HasMany<Swipe, $this> */
    public function receivedSwipes(): HasMany
    {
        return $this->hasMany(Swipe::class, 'target_user_id');
    }

    /** @return HasMany<MemberMatch, $this> */
    public function lowMatches(): HasMany
    {
        return $this->hasMany(MemberMatch::class, 'user_low_id');
    }

    /** @return HasMany<MemberMatch, $this> */
    public function highMatches(): HasMany
    {
        return $this->hasMany(MemberMatch::class, 'user_high_id');
    }

    /** @return HasMany<Block, $this> */
    public function blocksCreated(): HasMany
    {
        return $this->hasMany(Block::class, 'blocker_user_id');
    }

    /** @return HasMany<Block, $this> */
    public function blocksReceived(): HasMany
    {
        return $this->hasMany(Block::class, 'blocked_user_id');
    }

    /** @return HasMany<Message, $this> */
    public function authoredMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'author_user_id');
    }

    /** @return HasMany<SocialAccount, $this> */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /** @return HasMany<TermsAcceptance, $this> */
    public function termsAcceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    /** @param Builder<User> $query */
    public function scopeInGroupChat(Builder $query, GroupChat $chat): void
    {
        $context = $chat->trip ?? $chat->event;
        if ($context === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where('status', UserStatus::Active)
            ->where(fn (Builder $members) => $members
                ->whereKey($context->organizer_user_id)
                ->orWhereIn('id', $context->registrations()
                    ->where('status', 'accepted')->select('user_id')));
    }

    /** @param Builder<User> $query */
    public function scopeWithCurrentTerms(Builder $query): void
    {
        $query->whereHas('termsAcceptances', fn (Builder $acceptances) => $acceptances->where('terms_version', config('legal.terms.version')));
    }

    /** @return HasMany<Event, $this> */
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_user_id');
    }

    /** @return HasMany<EventRegistration, $this> */
    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /** @return HasMany<GroupChatMessage, $this> */
    public function authoredGroupChatMessages(): HasMany
    {
        return $this->hasMany(GroupChatMessage::class, 'author_user_id');
    }

    /** @return HasMany<GroupChatRead, $this> */
    public function groupChatReads(): HasMany
    {
        return $this->hasMany(GroupChatRead::class);
    }

    /** @return HasOne<PartnerProfile, $this> */
    public function partnerProfile(): HasOne
    {
        return $this->hasOne(PartnerProfile::class);
    }

    /** @return HasOne<PartnerNotificationPreference, $this> */
    public function partnerNotificationPreference(): HasOne
    {
        return $this->hasOne(PartnerNotificationPreference::class);
    }

    /** @return HasMany<PartnerAnnouncementDelivery, $this> */
    public function partnerAnnouncementDeliveries(): HasMany
    {
        return $this->hasMany(PartnerAnnouncementDelivery::class);
    }

    /** @param Builder<User> $query */
    public function scopeEligibleForPartnerAnnouncements(Builder $query): void
    {
        $query
            ->where('status', UserStatus::Active)
            ->whereNotNull('email_verified_at')
            ->whereNull('deletion_requested_at')
            ->whereHas(
                'roles',
                fn (Builder $roles) => $roles->where('name', RoleName::User),
            )
            ->where(function (Builder $preferences): void {
                $preferences
                    ->whereDoesntHave('partnerNotificationPreference')
                    ->orWhereHas(
                        'partnerNotificationPreference',
                        fn (Builder $preference) => $preference->where('enabled', true),
                    );
            });
    }

    /** @param Builder<User> $query */
    public function scopeEligibleForApplicationAnnouncements(Builder $query): void
    {
        $query->where('status', UserStatus::Active)->whereNotNull('email_verified_at')
            ->whereNull('deletion_requested_at')->whereDoesntHave('notificationPreferences', fn (Builder $preference) => $preference
            ->where('category', WebPushPreference::ApplicationAnnouncements)->where('enabled', false));
    }

    /** @return HasMany<RoleAudit, $this> */
    public function roleAuditsAsActor(): HasMany
    {
        return $this->hasMany(RoleAudit::class, 'actor_user_id');
    }

    /** @return HasMany<RoleAudit, $this> */
    public function roleAuditsAsTarget(): HasMany
    {
        return $this->hasMany(RoleAudit::class, 'target_user_id');
    }

    public function hasBlockedRelationshipWith(User $other): bool
    {
        return Block::query()
            ->where(function (Builder $query) use ($other): void {
                $query->where('blocker_user_id', $this->id)
                    ->where('blocked_user_id', $other->id);
            })
            ->orWhere(function (Builder $query) use ($other): void {
                $query->where('blocker_user_id', $other->id)
                    ->where('blocked_user_id', $this->id);
            })
            ->exists();
    }

    public function hasRole(string|RoleName $role): bool
    {
        $value = $role instanceof RoleName ? $role->value : $role;

        return $this->roles->contains(
            fn (Role $assignedRole): bool => $assignedRole->name->value === $value,
        );
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('app.fallback_locale', 'fr');
    }

    public function hasUsablePassword(): bool
    {
        return $this->password !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $this->getKey(), 'hash' => sha1($this->getEmailForVerification())],
        );

        Mail::to($this->email)->send(
            (new VerifyEmailMail($url))->locale($this->mailLocale()),
        );
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $url = route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ]);

        Mail::to($this->email)->send(
            (new ResetPasswordMail($token, $url))->locale($this->mailLocale()),
        );
    }

    private function mailLocale(): string
    {
        return $this->locale ?? app()->getLocale();
    }

    /** @return array{min_age: int, max_age: int, min_common_interests: int, cast_members_only: bool} */
    public function discoveryPreferences(): array
    {
        $age = $this->age ?? 18;

        return [
            'min_age' => $this->discovery_min_age ?? max(18, min(120, $age - 5)),
            'max_age' => $this->discovery_max_age ?? max(18, min(120, $age + 5)),
            'min_common_interests' => $this->discovery_min_common_interests ?? 0,
            'cast_members_only' => $this->discovery_cast_members_only ?? false,
        ];
    }

    /** @param array<string, mixed> $preferences */
    public function saveDiscoveryPreferences(array $preferences): void
    {
        $allowed = Arr::only($preferences, ['min_age', 'max_age', 'min_common_interests', 'cast_members_only']);

        $this->forceFill(Arr::prependKeysWith($allowed, 'discovery_'))->save();
    }

    /**
     * Calculate the user's current age from their birth date.
     *
     * @return Attribute<covariant int|null, never>
     */
    protected function age(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->birth_date?->age);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_version' => 'integer',
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'discovery_min_age' => 'integer',
            'discovery_max_age' => 'integer',
            'discovery_min_common_interests' => 'integer',
            'discovery_cast_members_only' => 'boolean',
            'status' => UserStatus::class,
            'deletion_requested_at' => 'immutable_datetime',
            'last_active_at' => 'datetime',
            'show_presence' => 'boolean',
            'visits_visibility' => VisitsVisibility::class,
            'admin_new_member_alerts' => 'boolean',
            'weekly_recap_messages' => 'boolean',
            'weekly_recap_matches' => 'boolean',
            'self_registered_at' => 'datetime',
            'new_member_announced_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
