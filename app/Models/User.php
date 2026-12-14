<?php

namespace App\Models;

use App\Casts\IndianPhoneCast;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'email_verified_at',
        'phone_verified_at',
        'password',
        'status',
        'suspended_at',
        'suspended_reason',
        'deactivated_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'phone' => IndianPhoneCast::class,
            'status' => UserStatus::class,
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_id');
    }

    public function businessOnboardings(): HasMany
    {
        return $this->hasMany(BusinessOnboarding::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function submittedVerifications(): HasMany
    {
        return $this->hasMany(BusinessVerification::class, 'submitted_by');
    }

    public function reviewedVerifications(): HasMany
    {
        return $this->hasMany(BusinessVerification::class, 'reviewed_by');
    }

    public function reportedModerationCases(): HasMany
    {
        return $this->hasMany(ModerationCase::class, 'reported_by');
    }

    public function assignedModerationCases(): HasMany
    {
        return $this->hasMany(ModerationCase::class, 'assigned_to');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active);
    }

    public function scopeWithRole(Builder $query, string $roleSlug): Builder
    {
        return $query->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('slug', $roleSlug));
    }

    public function hasRole(string $roleSlug): bool
    {
        return $this->role?->slug === $roleSlug;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function isBusinessOwner(): bool
    {
        return $this->hasRole(Role::BUSINESS_OWNER);
    }

    public function isPublicVisitor(): bool
    {
        return $this->hasRole(Role::PUBLIC_VISITOR);
    }

    public function isAccountActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    public function isDeactivated(): bool
    {
        return $this->status === UserStatus::Inactive;
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role?->slug) {
            Role::SUPER_ADMIN => 'admin.dashboard',
            Role::BUSINESS_OWNER => 'business.dashboard',
            default => 'account.profile',
        };
    }
}
