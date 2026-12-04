<?php

namespace App\Http\Controllers;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestReview;
use App\Support\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $user = $request->user();

        // An account sees every stage it holds: forms waiting for the first
        // approval, and (for approver 2) the ones already approved once.
        $stages = $user->approvesStages();

        // Newest forms first: the queue is read from the top down.
        $pending = MaterialRequest::query()
            ->pending()
            ->awaitingStages($stages)
            ->visibleTo($user)
            ->search($search)
            ->with(['preparer', 'firstApprover'])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10, ['*'], 'pending_page')
            ->withQueryString();

        // Everything this approver has already acted on, whatever its current
        // status: first approvals still waiting for the second approver, forms
        // waiting for SAP registration, and returned forms.
        $recent = MaterialRequest::query()
            ->whereHas('reviews', fn ($query) => $query->where('user_id', $user->id))
            ->whereNotIn('id', MaterialRequest::query()
                ->pending()
                ->awaitingStages($stages)
                ->select('id'))
            ->visibleTo($user)
            ->search($search)
            ->with(['preparer', 'approver'])
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10, ['*'], 'recent_page')
            ->withQueryString();

        return view('approvals.index', [
            'pending' => $pending,
            'recent' => $recent,
            'search' => $search,
        ]);
    }

    public function show(Request $request, MaterialRequest $materialRequest): View
    {
        $this->ensureCanView($materialRequest, $request);

        return view('approvals.show', [
            'material' => $materialRequest->load([
                'preparer',
                'firstApprover',
                'secondApprover',
                'approver',
                'reviewer',
                'reviews.user',
            ]),
        ]);
    }

    public function approve(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->ensureCanView($materialRequest, $request);
        abort_unless($materialRequest->isPending(), 403, 'This form has already been reviewed.');
        abort_unless(
            $materialRequest->canBeApprovedBy($request->user()),
            403,
            'This form is waiting for the other approver.'
        );

        $stage = $materialRequest->approvalStage();

        DB::transaction(function () use ($request, $materialRequest, $stage) {
            if ($stage === 1) {
                $materialRequest->update([
                    'first_approved_by' => $request->user()->id,
                    'first_approved_at' => now(),
                ]);

                $materialRequest->reviews()->create([
                    'user_id' => $request->user()->id,
                    'action' => MaterialRequestReview::ACTION_APPROVED,
                ]);

                return;
            }

            $materialRequest->update([
                'second_approved_by' => $request->user()->id,
                'second_approved_at' => now(),
                'status' => MaterialRequest::STATUS_APPROVED,
            ]);

            $materialRequest->reviews()->create([
                'user_id' => $request->user()->id,
                'action' => MaterialRequestReview::ACTION_SECOND_APPROVED,
            ]);
        });

        if ($stage === 1) {
            WorkflowNotifier::firstApproved($materialRequest);

            return redirect()
                ->route('approvals.show', $materialRequest)
                ->with('status', 'First approval recorded. The form now needs a second approver.');
        }

        WorkflowNotifier::approved($materialRequest);

        return redirect()
            ->route('approvals.show', $materialRequest)
            ->with('status', 'Second approval recorded. The form is now waiting for IT to register it in SAP.');
    }

    public function reject(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->ensureCanView($materialRequest, $request);
        abort_unless($materialRequest->isPending(), 403, 'This form has already been reviewed.');

        $data = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ], [
            'comment.required' => 'Tell the preparer what needs to be corrected.',
        ]);

        DB::transaction(function () use ($request, $materialRequest, $data) {
            $materialRequest->update([
                'status' => MaterialRequest::STATUS_REJECTED,
                'rejected_by' => $request->user()->id,
                'rejected_at' => now(),
                'rejection_reason' => $data['comment'],
            ]);

            $materialRequest->reviews()->create([
                'user_id' => $request->user()->id,
                'action' => MaterialRequestReview::ACTION_REJECTED,
                'comment' => $data['comment'],
            ]);
        });

        return redirect()
            ->route('approvals.show', $materialRequest)
            ->with('status', 'Form returned to '.$materialRequest->preparer->name.' for correction.');
    }

    /**
     * An approver only reaches forms from the departments IT gave them.
     */
    private function ensureCanView(MaterialRequest $materialRequest, Request $request): void
    {
        abort_unless(
            $materialRequest->isVisibleTo($request->user()),
            403,
            'This form belongs to a department you do not review.'
        );
    }
}
