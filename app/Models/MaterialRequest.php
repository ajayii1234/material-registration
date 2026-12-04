<?php

namespace App\Models;

use App\Support\MaterialFormOptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REGISTERED = 'registered';

    protected $fillable = [
        'user_id',
        'description',
        'material_id',
        'short_text',
        'ref',
        'basic_uom',
        'net_weight',
        'gross_weight',
        'unit',
        'volume',
        'volume_unit',
        'size_dimension',
        'selling_unit',
        'brand',
        'sku_group',
        'vendor',
        'other_vendor',
        'basic_buying_price',
        'remarks',
        'plants',
        'material_types',
        'storage_locations',
        'alternative_uoms',
        'status',
        'submitted_at',
        'first_approved_by',
        'first_approved_at',
        'second_approved_by',
        'second_approved_at',
        'sap_code',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'plants' => 'array',
            'material_types' => 'array',
            'storage_locations' => 'array',
            'alternative_uoms' => 'array',
            'submitted_at' => 'datetime',
            'first_approved_at' => 'datetime',
            'second_approved_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'net_weight' => 'decimal:3',
            'gross_weight' => 'decimal:3',
            'volume' => 'decimal:3',
            'basic_buying_price' => 'decimal:2',
        ];
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function firstApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'first_approved_by');
    }

    public function secondApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'second_approved_by');
    }

    /**
     * The IT user who registered the material in SAP.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MaterialRequestReview::class)->latest();
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Free-text search across the form, its SAP fields and the preparer.
     */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function ($query) use ($term, $like) {
            $query->where('description', 'like', $like)
                ->orWhere('short_text', 'like', $like)
                ->orWhere('ref', 'like', $like)
                ->orWhere('material_id', 'like', $like)
                ->orWhere('sap_code', 'like', $like)
                ->orWhereHas('preparer', fn ($preparer) => $preparer
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('department', 'like', $like));

            // "MR-00002" or just the number finds the form by its reference.
            if (preg_match('/^\s*(?:mr[-\s]*)?0*(\d+)\s*$/i', $term, $matches)) {
                $query->orWhere('id', (int) $matches[1]);
            }
        });
    }

    /**
     * Limit a query to the forms an approver may see, based on the
     * departments IT ticked for that approver (empty = every department).
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->seesAllDepartments()) {
            return $query;
        }

        return $query->whereHas('preparer', fn ($preparer) => $preparer
            ->whereIn('department', $user->approverDepartments()));
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->seesAllDepartments()
            || in_array((string) $this->preparer?->department, $user->approverDepartments(), true);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isRegistered(): bool
    {
        return $this->status === self::STATUS_REGISTERED;
    }

    /**
     * 1 = waiting for the first approver, 2 = waiting for the second
     * approver, 3 = both approvals are in.
     */
    public function approvalStage(): int
    {
        if ($this->first_approved_at === null) {
            return 1;
        }

        return $this->second_approved_at === null ? 2 : 3;
    }

    public function awaitingSecondApproval(): bool
    {
        return $this->isPending() && $this->approvalStage() === 2;
    }

    /**
     * Limit a query to the forms waiting on any of the given approval stages.
     */
    public function scopeAwaitingStages($query, array $stages)
    {
        return $query->where(function ($query) use ($stages) {
            if (in_array(1, $stages, true)) {
                $query->orWhereNull('first_approved_at');
            }

            if (in_array(2, $stages, true)) {
                $query->orWhere(fn ($query) => $query
                    ->whereNotNull('first_approved_at')
                    ->whereNull('second_approved_at'));
            }
        });
    }

    public function canBeApprovedBy(User $user): bool
    {
        if (! $this->isPending()) {
            return false;
        }

        // An account may hold approver 1, approver 2, or both. It may act on
        // any stage it holds, including the second one after doing the first.
        return $this->isVisibleTo($user)
            && in_array($this->approvalStage(), $user->approvesStages(), true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => $this->approvalStage() === 2
                ? 'Awaiting second approval'
                : 'Awaiting first approval',
            self::STATUS_APPROVED => 'Approved — awaiting SAP registration',
            self::STATUS_REJECTED => 'Returned for correction',
            self::STATUS_REGISTERED => 'Registered in SAP',
            default => ucfirst($this->status),
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'status-pending',
            self::STATUS_APPROVED => 'status-approved',
            self::STATUS_REJECTED => 'status-rejected',
            self::STATUS_REGISTERED => 'status-registered',
            default => 'status-pending',
        };
    }

    public function vendorLabel(): ?string
    {
        if ($this->vendor === MaterialFormOptions::OTHER_VENDOR) {
            return $this->other_vendor;
        }

        return $this->vendor;
    }

    public function plantLabels(): array
    {
        return MaterialFormOptions::labels(MaterialFormOptions::PLANTS, $this->plants);
    }

    public function materialTypeLabels(): array
    {
        return MaterialFormOptions::labels(MaterialFormOptions::MATERIAL_TYPES, $this->material_types);
    }

    public function storageLocationLabels(): array
    {
        return MaterialFormOptions::labels(MaterialFormOptions::STORAGE_LOCATIONS, $this->storage_locations);
    }

    public function filledAlternativeUnits(): array
    {
        return collect($this->alternative_uoms ?? [])
            ->filter(fn ($row) => collect($row)->filter(fn ($v) => filled($v))->isNotEmpty())
            ->values()
            ->all();
    }
}
