<?php

namespace App\Http\Controllers;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestReview;
use App\Support\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SapRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $awaiting = MaterialRequest::query()
            ->approved()
            ->search($search)
            ->with(['preparer', 'firstApprover', 'secondApprover'])
            ->latest('second_approved_at')
            ->latest('id')
            ->paginate(10, ['*'], 'awaiting_page')
            ->withQueryString();

        $registered = MaterialRequest::query()
            ->where('status', MaterialRequest::STATUS_REGISTERED)
            ->search($search)
            ->with(['preparer', 'approver'])
            ->latest('approved_at')
            ->latest('id')
            ->paginate(10, ['*'], 'registered_page')
            ->withQueryString();

        return view('registration.index', [
            'awaiting' => $awaiting,
            'registered' => $registered,
            'search' => $search,
        ]);
    }

    public function show(MaterialRequest $materialRequest): View
    {
        abort_unless(
            $materialRequest->isApproved() || $materialRequest->isRegistered(),
            403,
            'This form has not completed both approvals yet.'
        );

        return view('registration.show', [
            'material' => $materialRequest->load([
                'preparer',
                'firstApprover',
                'secondApprover',
                'approver',
                'reviews.user',
            ]),
        ]);
    }

    public function store(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        abort_unless($materialRequest->isApproved(), 403, 'This form is not waiting for SAP registration.');

        $data = $request->validate([
            'material_id' => [
                'required',
                'string',
                'max:255',
                'unique:material_requests,material_id,'.$materialRequest->id,
            ],
            'sap_code' => [
                'required',
                'string',
                'max:64',
                'unique:material_requests,sap_code,'.$materialRequest->id,
            ],
        ], [
            'material_id.required' => 'Enter the material ID created in SAP.',
            'material_id.unique' => 'This Material ID is already used by another form.',
            'sap_code.required' => 'Enter the SAP material code before confirming the registration.',
            'sap_code.unique' => 'This SAP material code is already linked to another registration.',
        ]);

        DB::transaction(function () use ($request, $materialRequest, $data) {
            $materialRequest->update([
                'status' => MaterialRequest::STATUS_REGISTERED,
                'material_id' => $data['material_id'],
                'sap_code' => $data['sap_code'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $materialRequest->reviews()->create([
                'user_id' => $request->user()->id,
                'action' => MaterialRequestReview::ACTION_REGISTERED,
                'comment' => 'Material ID '.$data['material_id'].' · SAP code '.$data['sap_code'],
            ]);
        });

        WorkflowNotifier::registered($materialRequest);

        return redirect()
            ->route('registration.show', $materialRequest)
            ->with('status', 'Registered in SAP with material ID '.$data['material_id'].' and code '.$data['sap_code'].'.');
    }
}
