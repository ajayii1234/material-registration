<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PREPARER = 'preparer';
    public const ROLE_APPROVER_1 = 'approver1';
    public const ROLE_APPROVER_2 = 'approver2';
    public const ROLE_IT = 'it';

    public const DEPARTMENTS = [
        'OTHERS',
        'SALES',
        'LOGISTIC',
        'GA',
        'FINANCE',
        'IT',
        'HR',
        'HEAD OPERATION',
        'SALES ADMIN',
        'AUDIT',
        'MAINTENANCE',
        'TRADE MARKETING',
    ];

    /**
     * Every role an IT administrator can assign, with its display label.
     *
     * @return array<string, string>
     */
    public static function roles(): array
    {
        return [
            self::ROLE_PREPARER => 'Preparer',
            self::ROLE_APPROVER_1 => 'Approver 1 (first approval)',
            self::ROLE_APPROVER_2 => 'Approver 2 (second approval)',
            self::ROLE_IT => 'IT (SAP registration & user management)',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'department',
        'role',
        'roles',
        'approver_departments',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'roles' => 'array',
            'approver_departments' => 'array',
        ];
    }

    /**
     * Keep "roles" clean and mirror its first entry into the legacy "role"
     * column, so an account always has at least one role.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $roles = collect($user->roles ?? [])
                ->filter(fn ($role) => is_string($role) && array_key_exists($role, self::roles()))
                ->unique()
                ->values()
                ->all();

            if ($roles === []) {
                $fallback = $user->attributes['role'] ?? null;
                $roles = is_string($fallback) && array_key_exists($fallback, self::roles())
                    ? [$fallback]
                    : [self::ROLE_PREPARER];
            }

            $user->attributes['roles'] = json_encode($roles);
            $user->attributes['role'] = $roles[0];
        });
    }

    /**
     * Free-text search across the account's name, email, department and roles.
     */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';
        $needle = mb_strtolower($term);

        return $query->where(function ($query) use ($like, $needle) {
            $query->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('department', 'like', $like);

            // "approver 2" or "approver2" finds everyone holding that role.
            $roles = collect(self::roles())
                ->filter(fn (string $label, string $role) => str_contains(mb_strtolower($label), $needle)
                    || str_contains(mb_strtolower($role), $needle))
                ->keys();

            if ($roles->isNotEmpty()) {
                $query->orWhere(function ($query) use ($roles) {
                    foreach ($roles as $role) {
                        $query->orWhere('roles', 'like', '%"'.$role.'"%');
                    }
                });
            }
        });
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token, $this->email));
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles ?? [], true);
    }

    public function isApprover(): bool
    {
        return $this->hasRole(self::ROLE_APPROVER_1) || $this->hasRole(self::ROLE_APPROVER_2);
    }

    /**
     * Every approval stage this account may act on, in workflow order.
     *
     * @return list<int>
     */
    public function approvesStages(): array
    {
        return collect([
            self::ROLE_APPROVER_1 => 1,
            self::ROLE_APPROVER_2 => 2,
        ])
            ->filter(fn (int $stage, string $role) => $this->hasRole($role))
            ->values()
            ->all();
    }

    /**
     * The departments this approver may review. An empty list means every
     * department, so an approver IT has not restricted yet keeps full access.
     *
     * @return list<string>
     */
    public function approverDepartments(): array
    {
        return collect($this->approver_departments ?? [])
            ->filter(fn ($department) => is_string($department) && in_array($department, self::DEPARTMENTS, true))
            ->unique()
            ->values()
            ->all();
    }

    public function seesAllDepartments(): bool
    {
        return $this->approverDepartments() === [];
    }

    public function canViewDepartment(?string $department): bool
    {
        $allowed = $this->approverDepartments();

        return $allowed === [] || in_array((string) $department, $allowed, true);
    }

    /**
     * How the approver's department access reads on screen.
     */
    public function departmentAccessLabel(): string
    {
        return $this->seesAllDepartments()
            ? 'All departments'
            : implode(', ', $this->approverDepartments());
    }

    public function isPreparer(): bool
    {
        return $this->hasRole(self::ROLE_PREPARER);
    }

    public function isIt(): bool
    {
        return $this->hasRole(self::ROLE_IT);
    }

    /**
     * @return list<string>
     */
    public function roleLabels(): array
    {
        return collect($this->roles ?? [])
            ->map(fn (string $role) => self::roles()[$role] ?? ucfirst($role))
            ->values()
            ->all();
    }

    public function roleLabel(): string
    {
        return implode(', ', $this->roleLabels()) ?: '—';
    }

    public function materialRequests(): HasMany
    {
        return $this->hasMany(MaterialRequest::class);
    }

    public function pendingApprovalsCount(): int
    {
        $stages = $this->approvesStages();

        if ($stages === []) {
            return 0;
        }

        return MaterialRequest::query()
            ->pending()
            ->awaitingStages($stages)
            ->visibleTo($this)
            ->count();
    }

    public function awaitingSapRegistrationCount(): int
    {
        return MaterialRequest::query()->approved()->count();
    }

    public function returnedRequestsCount(): int
    {
        return $this->materialRequests()
            ->where('status', MaterialRequest::STATUS_REJECTED)
            ->count();
    }
}
