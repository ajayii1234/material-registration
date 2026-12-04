<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * IT manages every account in the system and assigns the roles each person gets.
 * One account may hold several roles, e.g. approver 1 and approver 2.
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->search($search)
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    /**
     * Every approver 1 / approver 2 account, with the departments whose forms
     * each of them may review.
     */
    public function approvers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $approvers = User::query()
            ->where(function ($query) {
                $query->whereJsonContains('roles', User::ROLE_APPROVER_1)
                    ->orWhereJsonContains('roles', User::ROLE_APPROVER_2);
            })
            ->search($search)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('users.approvers', [
            'approvers' => $approvers,
            'search' => $search,
        ]);
    }

    /**
     * Save the departments an approver is allowed to review. Ticking every
     * department stores an empty list, which means "all departments".
     */
    public function updateApproverDepartments(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isApprover(), 404);

        $data = $request->validate([
            'departments' => ['array'],
            'departments.*' => ['string', Rule::in(User::DEPARTMENTS)],
        ]);

        $departments = collect($data['departments'] ?? [])
            ->unique()
            ->values()
            ->all();

        if (count($departments) === count(User::DEPARTMENTS)) {
            $departments = [];
        }

        $user->update(['approver_departments' => $departments]);

        return redirect()
            ->route('users.approvers')
            ->with('status', $departments === []
                ? $user->name.' can review forms from every department.'
                : $user->name.' can now review forms from: '.implode(', ', $departments).'.');
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'department' => ['required', 'string', Rule::in(User::DEPARTMENTS)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(array_keys(User::roles()))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'roles.required' => 'Choose at least one role for this person.',
            'roles.min' => 'Choose at least one role for this person.',
            'roles.*.in' => 'Choose one of the available roles.',
            'department.required' => 'Select the department this person belongs to.',
            'department.in' => 'Choose one of the available departments.',
        ]);

        $roles = array_values(array_unique($data['roles']));
        $data['roles'] = $roles;
        $data['role'] = $roles[0];

        $user = User::create($data);

        return redirect()
            ->route('users.index')
            ->with('status', $user->name.' was created as '.$user->roleLabel().'.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(array_keys(User::roles()))],
        ], [
            'roles.required' => 'Keep at least one role on this account.',
            'roles.min' => 'Keep at least one role on this account.',
            'roles.*.in' => 'Choose one of the available roles.',
        ]);

        $roles = array_values(array_unique($data['roles']));

        if ($user->is($request->user()) && ! in_array(User::ROLE_IT, $roles, true)) {
            throw ValidationException::withMessages([
                'roles' => 'You cannot remove the IT role from your own account, or you will lose access to user management.',
            ]);
        }

        $user->update([
            'roles' => $roles,
            'role' => $roles[0],
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', $user->name.' now has the roles: '.$user->roleLabel().'.');
    }
}
