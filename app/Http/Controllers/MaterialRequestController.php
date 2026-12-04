<?php

namespace App\Http\Controllers;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestReview;
use App\Support\MaterialFormOptions;
use App\Support\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaterialRequestController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        // The newest form is always on top, ten per page.
        $materialRequests = $request->user()
            ->materialRequests()
            ->search($search)
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('material-requests.index', [
            'materialRequests' => $materialRequests,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('material-requests.create', [
            'material' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $material = DB::transaction(function () use ($request, $data) {
            $material = $request->user()->materialRequests()->create([
                ...$this->payload($data),
                'status' => MaterialRequest::STATUS_PENDING,
                'submitted_at' => now(),
            ]);

            $material->reviews()->create([
                'user_id' => $request->user()->id,
                'action' => MaterialRequestReview::ACTION_SUBMITTED,
            ]);

            return $material;
        });

        WorkflowNotifier::submitted($material);

        return redirect()
            ->route('requests.show', $material)
            ->with('status', 'Form submitted. It is now waiting for approval.');
    }

    public function show(Request $request, MaterialRequest $materialRequest): View
    {
        $this->ensureCanView($request, $materialRequest);

        return view('material-requests.show', [
            'material' => $materialRequest->load(['preparer', 'approver', 'reviewer', 'reviews.user']),
        ]);
    }

    public function edit(Request $request, MaterialRequest $materialRequest): View
    {
        $this->ensureCanEdit($request, $materialRequest);

        return view('material-requests.edit', [
            'material' => $materialRequest,
        ]);
    }

    public function update(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->ensureCanEdit($request, $materialRequest);

        $data = $this->validated($request, $materialRequest);

        DB::transaction(function () use ($request, $materialRequest, $data) {
            $materialRequest->update([
                ...$this->payload($data),
                'status' => MaterialRequest::STATUS_PENDING,
                'submitted_at' => now(),
                'first_approved_by' => null,
                'first_approved_at' => null,
                'second_approved_by' => null,
                'second_approved_at' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $materialRequest->reviews()->create([
                'user_id' => $request->user()->id,
                'action' => MaterialRequestReview::ACTION_RESUBMITTED,
                'comment' => $request->input('resubmission_note'),
            ]);
        });

        WorkflowNotifier::submitted($materialRequest);

        return redirect()
            ->route('requests.show', $materialRequest)
            ->with('status', 'Corrections saved and the form was resubmitted for approval.');
    }

    private function ensureCanView(Request $request, MaterialRequest $material): void
    {
        $user = $request->user();

        abort_unless($user->isApprover() || $material->user_id === $user->id, 403);
    }

    private function ensureCanEdit(Request $request, MaterialRequest $material): void
    {
        abort_unless($material->user_id === $request->user()->id, 403);
        abort_unless($material->isRejected(), 403, 'Only forms returned for correction can be edited.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?MaterialRequest $material = null): array
    {
        return $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            // A Material ID may only belong to one form, whichever role typed it.
            'material_id' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('material_requests', 'material_id')->ignore($material?->id),
            ],
            'short_text' => ['nullable', 'string', 'max:255'],
            'ref' => ['nullable', 'string', 'max:255'],

            'basic_uom' => ['nullable', Rule::in(MaterialFormOptions::BASIC_UOMS)],
            'net_weight' => ['nullable', 'numeric', 'min:0'],
            'gross_weight' => ['nullable', 'numeric', 'min:0'],
            'volume' => ['nullable', 'numeric', 'min:0'],
            'size_dimension' => ['nullable', 'string', 'max:255'],
            'selling_unit' => ['nullable', 'string', 'max:255'],

            'brand' => ['nullable', 'string', 'max:255'],
            'sku_group' => ['nullable', 'string', 'max:255'],

            'vendor' => ['nullable', Rule::in(array_keys(MaterialFormOptions::VENDORS))],
            'other_vendor' => ['nullable', 'string', 'max:255'],
            'basic_buying_price' => ['nullable', 'numeric', 'min:0'],

            'remarks' => ['nullable', 'string', 'max:2000'],

            'plants' => ['nullable', 'array'],
            'plants.*' => [Rule::in(array_keys(MaterialFormOptions::PLANTS))],

            'material_types' => ['nullable', 'array'],
            'material_types.*' => [Rule::in(array_keys(MaterialFormOptions::MATERIAL_TYPES))],

            'storage_locations' => ['nullable', 'array'],
            'storage_locations.*' => [Rule::in(array_keys(MaterialFormOptions::STORAGE_LOCATIONS))],

            'alternative_uoms' => ['nullable', 'array'],
            'alternative_uoms.*.x' => ['nullable', 'numeric', 'min:0'],
            'alternative_uoms.*.aun' => ['nullable', 'string', 'max:255'],
            'alternative_uoms.*.y' => ['nullable', 'numeric', 'min:0'],
            'alternative_uoms.*.bun' => ['nullable', 'string', 'max:255'],

            'resubmission_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'material_id.unique' => 'This Material ID is already used by another form.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $alternatives = collect($data['alternative_uoms'] ?? [])
            ->map(fn (array $row) => [
                'x' => $row['x'] ?? null,
                'aun' => $row['aun'] ?? null,
                'y' => $row['y'] ?? null,
                'bun' => $row['bun'] ?? null,
            ])
            ->filter(fn (array $row) => collect($row)->filter(fn ($value) => filled($value))->isNotEmpty())
            ->values()
            ->all();

        return [
            ...collect($data)->except(['alternative_uoms', 'resubmission_note'])->all(),
            'plants' => array_values($data['plants'] ?? []),
            'material_types' => array_values($data['material_types'] ?? []),
            'storage_locations' => array_values($data['storage_locations'] ?? []),
            'alternative_uoms' => $alternatives,
            'unit' => 'KG',
            'volume_unit' => 'CCM',
        ];
    }
}
