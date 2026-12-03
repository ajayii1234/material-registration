<?php

namespace App\Support;

use App\Models\MaterialRequest;
use App\Models\User;
use App\Notifications\MaterialRequestAwaitingSap;
use App\Notifications\MaterialRequestAwaitingSecondApproval;
use App\Notifications\MaterialRequestRegistered;
use App\Notifications\MaterialRequestSubmitted;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Emails the people who have to act next in the material registration workflow.
 */
class WorkflowNotifier
{
    public static function submitted(MaterialRequest $material): void
    {
        self::send(
            self::role(User::ROLE_APPROVER_1),
            new MaterialRequestSubmitted($material->loadMissing('preparer')),
        );
    }

    public static function firstApproved(MaterialRequest $material): void
    {
        self::send(
            self::role(User::ROLE_APPROVER_2),
            new MaterialRequestAwaitingSecondApproval($material->loadMissing(['preparer', 'firstApprover'])),
        );
    }

    public static function approved(MaterialRequest $material): void
    {
        self::send(
            self::role(User::ROLE_IT),
            new MaterialRequestAwaitingSap($material->loadMissing('preparer')),
        );
    }

    /**
     * Tell the preparer, both approvers and every IT user that the material is in SAP.
     */
    public static function registered(MaterialRequest $material): void
    {
        $material->loadMissing(['preparer', 'firstApprover', 'secondApprover', 'approver']);

        $recipients = collect([$material->preparer, $material->firstApprover, $material->secondApprover])
            ->filter()
            ->merge(self::role(User::ROLE_IT))
            ->unique('id')
            ->values();

        self::send($recipients, new MaterialRequestRegistered($material));
    }

    /**
     * A mail problem must never undo or block a workflow step that is already saved.
     */
    private static function send(iterable $recipients, object $notification): void
    {
        try {
            Notification::send($recipients, $notification);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @return Collection<int, User>
     */
    private static function role(string $role): Collection
    {
        return User::query()->whereJsonContains('roles', $role)->get();
    }
}
