<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequestReview extends Model
{
    public const ACTION_SUBMITTED = 'submitted';
    public const ACTION_RESUBMITTED = 'resubmitted';
    public const ACTION_REJECTED = 'rejected';
    public const ACTION_APPROVED = 'approved';
    public const ACTION_SECOND_APPROVED = 'second_approved';
    public const ACTION_REGISTERED = 'registered';

    protected $fillable = [
        'material_request_id',
        'user_id',
        'action',
        'comment',
    ];

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_SUBMITTED => 'Submitted for approval',
            self::ACTION_RESUBMITTED => 'Resubmitted after correction',
            self::ACTION_REJECTED => 'Returned for correction',
            self::ACTION_APPROVED => 'First approval given',
            self::ACTION_SECOND_APPROVED => 'Second approval given',
            self::ACTION_REGISTERED => 'Registered in SAP',
            default => ucfirst($this->action),
        };
    }
}
