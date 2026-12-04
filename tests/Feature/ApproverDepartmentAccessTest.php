<?php

namespace Tests\Feature;

use App\Models\MaterialRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApproverDepartmentAccessTest extends TestCase
{
    use RefreshDatabase;

    private function preparer(string $department, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_PREPARER,
            'department' => $department,
        ], $overrides));
    }

    private function submit(User $preparer, string $shortText): MaterialRequest
    {
        $this->actingAs($preparer)->post(route('requests.store'), [
            'short_text' => $shortText,
            'description' => 'Material for '.$shortText,
        ])->assertSessionHasNoErrors();

        return MaterialRequest::query()->where('user_id', $preparer->id)->sole();
    }

    public function test_it_manages_which_departments_each_approver_can_review(): void
    {
        $it = User::factory()->create(['role' => User::ROLE_IT]);
        $approverOne = User::factory()->create([
            'role' => User::ROLE_APPROVER_1,
            'department' => 'FINANCE',
        ]);
        $approverTwo = User::factory()->create([
            'role' => User::ROLE_APPROVER_2,
            'department' => 'SALES',
        ]);
        $plainPreparer = $this->preparer('LOGISTIC');

        // Only IT reaches the approver access screen.
        $this->actingAs($approverOne)->get(route('users.approvers'))->assertForbidden();
        $this->actingAs($plainPreparer)->get(route('users.approvers'))->assertForbidden();

        $this->actingAs($it)->get(route('users.approvers'))
            ->assertOk()
            ->assertSee($approverOne->name)
            ->assertSee($approverTwo->name)
            ->assertSee('TRADE MARKETING')
            ->assertSee('All departments');

        // Restrict approver 1 to FINANCE and HR.
        $this->actingAs($it)->put(route('users.approver-departments.update', $approverOne), [
            'departments' => ['FINANCE', 'HR'],
        ])->assertRedirect(route('users.approvers'));

        $approverOne->refresh();
        $this->assertSame(['FINANCE', 'HR'], $approverOne->approver_departments);
        $this->assertFalse($approverOne->seesAllDepartments());
        $this->assertTrue($approverOne->canViewDepartment('FINANCE'));
        $this->assertFalse($approverOne->canViewDepartment('SALES'));

        // Ticking every department restores full access.
        $this->actingAs($it)->put(route('users.approver-departments.update', $approverOne), [
            'departments' => User::DEPARTMENTS,
        ])->assertRedirect(route('users.approvers'));

        $this->assertTrue($approverOne->refresh()->seesAllDepartments());

        // Only the known departments are accepted.
        $this->actingAs($it)->put(route('users.approver-departments.update', $approverOne), [
            'departments' => ['MARKETING'],
        ])->assertSessionHasErrors('departments.0');

        // A non-approver has no approver access to configure.
        $this->actingAs($it)->put(route('users.approver-departments.update', $plainPreparer), [
            'departments' => ['FINANCE'],
        ])->assertNotFound();
    }

    public function test_an_approver_only_sees_and_acts_on_forms_from_their_departments(): void
    {
        $it = User::factory()->create(['role' => User::ROLE_IT]);
        $approverOne = User::factory()->create([
            'role' => User::ROLE_APPROVER_1,
            'department' => 'FINANCE',
            'approver_departments' => ['FINANCE'],
        ]);
        $approverTwo = User::factory()->create([
            'role' => User::ROLE_APPROVER_2,
            'department' => 'SALES',
            'approver_departments' => ['SALES'],
        ]);

        $financeForm = $this->submit($this->preparer('FINANCE'), 'Finance carton');
        $salesForm = $this->submit($this->preparer('SALES'), 'Sales carton');

        // The queue only lists the form from an allowed department.
        $this->actingAs($approverOne)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Finance carton')
            ->assertDontSee('Sales carton');

        $this->actingAs($approverOne)->get(route('approvals.show', $salesForm))->assertForbidden();
        $this->actingAs($approverOne)->post(route('approvals.approve', $salesForm))->assertForbidden();
        $this->actingAs($approverOne)
            ->post(route('approvals.reject', $salesForm), ['comment' => 'Not mine to review.'])
            ->assertForbidden();

        $this->assertSame(MaterialRequest::STATUS_PENDING, $salesForm->refresh()->status);

        // The allowed form is handled normally.
        $this->actingAs($approverOne)->post(route('approvals.approve', $financeForm))->assertRedirect();
        $this->assertSame($approverOne->id, $financeForm->refresh()->first_approved_by);

        // Approver 2 is scoped the same way at the second stage.
        $this->actingAs($approverTwo)->get(route('approvals.index'))
            ->assertOk()
            ->assertDontSee('Finance carton');
        $this->actingAs($approverTwo)->get(route('approvals.show', $financeForm))->assertForbidden();

        $this->actingAs($it)->get(route('users.approvers'))
            ->assertOk()
            ->assertSee('FINANCE')
            ->assertSee('SALES');
    }

    public function test_an_unrestricted_approver_still_reviews_every_department(): void
    {
        $approver = User::factory()->create([
            'role' => User::ROLE_APPROVER_1,
            'department' => 'FINANCE',
        ]);

        $this->assertTrue($approver->seesAllDepartments());
        $this->assertSame('All departments', $approver->departmentAccessLabel());

        $this->submit($this->preparer('LOGISTIC'), 'Logistic carton');
        $this->submit($this->preparer('SALES'), 'Sales carton');

        $this->actingAs($approver)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Logistic carton')
            ->assertSee('Sales carton')
            ->assertSee('All departments');
    }
}
