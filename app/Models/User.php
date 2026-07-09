<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_LIBRARIAN = 'librarian';
    public const ROLE_MEMBER = 'member';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'department',
        'groq_api_key',
        'groq_usage_count',
        'profile_picture',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'groq_api_key' => 'encrypted',
        ];
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function reviewedBorrowAppeals(): HasMany
    {
        return $this->hasMany(BorrowAppeal::class, 'reviewed_by_user_id');
    }

    public function subjectPreferences(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'member_subject_preferences')->withTimestamps();
    }

    public function sentChatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function assignedChatThreads(): HasMany
    {
        return $this->hasMany(ChatThread::class, 'assigned_staff_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isLibrarian(): bool
    {
        return $this->role === self::ROLE_LIBRARIAN;
    }

    public function isMember(): bool
    {
        return $this->role === self::ROLE_MEMBER;
    }

    /**
     * Admin and librarian share most management permissions.
     */
    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_LIBRARIAN], true);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('role', [self::ROLE_ADMIN, self::ROLE_LIBRARIAN]);
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    public function scopeLibrarians(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_LIBRARIAN);
    }

    public function syncMemberProfileForRole(string $role): void
    {
        if ($role === self::ROLE_MEMBER && ! $this->member) {
            \App\Models\Member::create([
                'user_id' => $this->id,
                'membership_expires_at' => null,
            ]);

            return;
        }

        if ($role !== self::ROLE_MEMBER && $this->member) {
            $this->member->update(['membership_expires_at' => null]);
        }
    }

    /**
     * Dashboard route name based on role (AC-07).
     */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_LIBRARIAN => 'librarian.dashboard',
            default => 'member.dashboard',
        };
    }

    /**
     * Get the role attribute, overriding it for admin users in a demo session.
     */
    public function getRoleAttribute($value)
    {
        if (isset($this->attributes['role']) && $this->attributes['role'] === self::ROLE_ADMIN && session()->has('demo_role')) {
            return session('demo_role');
        }
        return $value;
    }

    /**
     * Get the member attribute, dynamically returning a demo member for admins simulating the member role.
     */
    public function getMemberAttribute($value)
    {
        if (isset($this->attributes['role']) && $this->attributes['role'] === self::ROLE_ADMIN && session('demo_role') === self::ROLE_MEMBER) {
            $demoMemberId = session('demo_member_id');

            if ($demoMemberId) {
                return \App\Models\Member::find($demoMemberId) ?? \App\Models\Member::first() ?? new \App\Models\Member();
            }

            return \App\Models\Member::first() ?? new \App\Models\Member();
        }

        return $this->getRelationValue('member');
    }
}
