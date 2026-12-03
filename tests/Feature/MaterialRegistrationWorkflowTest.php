<?php

namespace Tests\Feature;

use App\Models\MaterialRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialRegistrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'description' => 'EuroMega branded carton',
            'material_id' => '',
            'short_text' => 'Carton 500g',
            'ref' => 'REF-1',
            'basic_uom' => 'CTN',
            'net_weight' => 10,
            'gross_weight' => 10.5,
            'volume' => 20,
            'size_dimension' => '40x30x25',
            'selling_unit' => 'CTN',
            'brand' => 'ISO Kin',
            'sku_group' => 'GRP-1',
            'vendor' => 'other',
            'other_vendor' => 'Acme Ltd',
            'basic_buying_price' => 1250.5,
            'remarks' => 'Fragile goods',
            'plants' => ['D111', 'D142'],
            'material_types' => ['ZPAC'],
            'storage_locations' => ['PK'],
            'alternative_uoms' => [
                ['x' => 1, 'aun' => 'CTN', 'y' => 12, 'bun' => 'PC'],
                ['x' => '', 'aun' => '', 'y' => '', 'bun' => ''],
                ['x' => '', 'aun' => '', 'y' => '', 'bun' => ''],
            ],
        ], $overrides);
    }

    private function users(): array
    {
        return [
            User::factory()->create(['role' => User::ROLE_PREPARER]),
            User::factory()->create(['role' => User::ROLE_APPROVER_1]),
            User::factory()->create(['role' => User::ROLE_APPROVER_2]),
            User::factory()->create(['role' => User::ROLE_IT]),
        ];
    }

    private function submit(User $preparer): MaterialRequest
    {
        $this->actingAs($preparer)->post(route('requests.store'), $this->payload());

        return MaterialRequest::sole();
    }

    public function test_form_goes_through_two_approvals_then_it_registers_it_in_sap(): void
    {
        [$preparer, $firstApprover, $secondApprover, $it] = $this->users();

        // The preparer may leave the Material ID empty.
        $material = $this->submit($preparer);

        $this->assertSame(User::ROLE_PREPARER, $preparer->role);
        $this->assertSame($preparer->id, $material->user_id);
        $this->assertSame(MaterialRequest::STATUS_PENDING, $material->status);
        $this->assertNull($material->material_id);
        $this->assertSame(1, $material->approvalStage());

        // Approver 1 gives the first approval.
        $this->actingAs($firstApprover)
            ->post(route('approvals.approve', $material))
            ->assertRedirect(route('approvals.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_PENDING, $material->status);
        $this->assertSame($firstApprover->id, $material->first_approved_by);
        $this->assertNull($material->second_approved_by);
        $this->assertSame(2, $material->approvalStage());
        $this->assertDatabaseHas('material_request_reviews', [
            'material_request_id' => $material->id,
            'action' => 'approved',
        ]);

        // Approver 1 cannot approve the same form twice.
        $this->actingAs($firstApprover)
            ->post(route('approvals.approve', $material))
            ->assertForbidden();

        $this->actingAs($firstApprover)->get(route('approvals.show', $material))
            ->assertOk()
            ->assertSee('Waiting for the second approver');

        // Their review stays in the first approver's recently reviewed list
        // even though the form now waits for the second approver.
        $this->actingAs($firstApprover)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Nothing is waiting for your approval right now.')
            ->assertSee('Carton 500g')
            ->assertSee('Awaiting second approval');

        // Approver 2 completes the approvals.
        $this->actingAs($secondApprover)
            ->post(route('approvals.approve', $material))
            ->assertRedirect(route('approvals.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_APPROVED, $material->status);
        $this->assertSame($secondApprover->id, $material->second_approved_by);
        $this->assertNull($material->sap_code);
        $this->assertDatabaseHas('material_request_reviews', [
            'material_request_id' => $material->id,
            'action' => 'second_approved',
        ]);

        // The approvers no longer make decisions once IT's turn comes.
        $this->actingAs($secondApprover)
            ->post(route('approvals.approve', $material))
            ->assertForbidden();

        $this->actingAs($secondApprover)->get(route('approvals.show', $material))
            ->assertOk()
            ->assertSee('Both approvals complete');

        // IT sees the approved form and must supply a Material ID.
        $this->actingAs($it)->get(route('registration.index'))
            ->assertOk()
            ->assertSee('Carton 500g');

        $this->actingAs($it)->get(route('registration.show', $material))
            ->assertOk()
            ->assertSee('Carton 500g')
            ->assertSee('Lagos Depot')
            ->assertSee('Packaging materials')
            ->assertSee('Acme Ltd');

        $this->actingAs($it)
            ->post(route('registration.store', $material), ['material_id' => '', 'sap_code' => '000000000012345678'])
            ->assertSessionHasErrors('material_id');

        $this->actingAs($it)
            ->post(route('registration.store', $material), ['material_id' => 'MAT-777', 'sap_code' => ''])
            ->assertSessionHasErrors('sap_code');

        $this->actingAs($it)
            ->post(route('registration.store', $material), ['material_id' => 'MAT-777', 'sap_code' => '000000000012345678'])
            ->assertRedirect(route('registration.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_REGISTERED, $material->status);
        $this->assertSame('MAT-777', $material->material_id);
        $this->assertSame('000000000012345678', $material->sap_code);
        $this->assertSame($it->id, $material->approved_by);
        $this->assertNotNull($material->approved_at);
        $this->assertDatabaseHas('material_request_reviews', [
            'material_request_id' => $material->id,
            'action' => 'registered',
        ]);

        // Everyone involved sees the SAP code.
        $this->actingAs($preparer)->get(route('requests.show', $material))
            ->assertOk()
            ->assertSee('Registered in SAP')
            ->assertSee('MAT-777')
            ->assertSee('000000000012345678');

        $this->actingAs($preparer)->get(route('requests.index'))
            ->assertOk()
            ->assertSee('000000000012345678');

        $this->actingAs($it)->get(route('registration.show', $material))
            ->assertOk()
            ->assertSee('000000000012345678');

        // No form is left in either queue.
        $this->assertSame(0, MaterialRequest::query()->pending()->count());
        $this->assertSame(0, MaterialRequest::query()->approved()->count());
    }

    public function test_each_approver_role_only_handles_its_own_stage(): void
    {
        [$preparer, $firstApprover, $secondApprover] = $this->users();

        $material = $this->submit($preparer);

        // Approver 2 cannot give the first approval.
        $this->actingAs($secondApprover)->get(route('approvals.index'))
            ->assertOk()
            ->assertDontSee('Carton 500g');
        $this->actingAs($secondApprover)
            ->post(route('approvals.approve', $material))
            ->assertForbidden();

        $this->actingAs($firstApprover)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Carton 500g');

        $this->actingAs($firstApprover)
            ->post(route('approvals.approve', $material))
            ->assertRedirect();

        $material->refresh();
        $this->assertSame(2, $material->approvalStage());

        // Approver 1 cannot give the second approval, but the form they already
        // reviewed stays in their history.
        $this->actingAs($firstApprover)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Nothing is waiting for your approval right now.')
            ->assertSee('Awaiting second approval');
        $this->actingAs($firstApprover)
            ->post(route('approvals.approve', $material))
            ->assertForbidden();

        // The second stage now belongs to approver 2.
        $this->actingAs($secondApprover)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Carton 500g');
        $this->actingAs($secondApprover)
            ->post(route('approvals.approve', $material))
            ->assertRedirect();

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_APPROVED, $material->status);
        $this->assertSame($secondApprover->id, $material->second_approved_by);
    }

    public function test_rejection_returns_the_form_and_resubmission_needs_both_approvals_again(): void
    {
        [$preparer, $firstApprover, $secondApprover] = $this->users();

        $material = $this->submit($preparer);

        $this->actingAs($firstApprover)
            ->post(route('approvals.approve', $material))
            ->assertRedirect();

        $this->actingAs($secondApprover)
            ->post(route('approvals.reject', $material), ['comment' => 'Short text is unclear.'])
            ->assertRedirect(route('approvals.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_REJECTED, $material->status);
        $this->assertSame('Short text is unclear.', $material->rejection_reason);
        $this->assertSame($secondApprover->id, $material->rejected_by);

        $this->actingAs($preparer)->get(route('requests.show', $material))
            ->assertOk()
            ->assertSee('Returned for correction')
            ->assertSee('Short text is unclear.')
            ->assertSee('Make corrections');

        $this->actingAs($preparer)->get(route('requests.edit', $material))->assertOk();
        $otherPreparer = User::factory()->create(['role' => User::ROLE_PREPARER]);
        $this->actingAs($otherPreparer)->get(route('requests.edit', $material))->assertForbidden();
        $this->actingAs($otherPreparer)->get(route('requests.show', $material))->assertForbidden();

        $this->actingAs($preparer)
            ->put(route('requests.update', $material), $this->payload([
                'short_text' => 'Carton 500g corrected',
                'resubmission_note' => 'Clarified the short text.',
            ]))
            ->assertRedirect(route('requests.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_PENDING, $material->status);
        $this->assertNull($material->rejection_reason);
        $this->assertNull($material->rejected_by);
        $this->assertNull($material->first_approved_by);
        $this->assertNull($material->first_approved_at);
        $this->assertNull($material->second_approved_by);
        $this->assertSame(1, $material->approvalStage());
        $this->assertDatabaseHas('material_request_reviews', [
            'material_request_id' => $material->id,
            'action' => 'resubmitted',
            'comment' => 'Clarified the short text.',
        ]);

        $this->actingAs($preparer)->get(route('requests.edit', $material))->assertForbidden();
    }

    public function test_only_it_can_reach_sap_registration_and_only_approved_forms_appear(): void
    {
        [$preparer, $firstApprover, $secondApprover, $it] = $this->users();

        $material = $this->submit($preparer);

        // Not approved yet: IT cannot register it and it is not in the queue.
        $this->actingAs($it)->get(route('registration.show', $material))->assertForbidden();
        $this->actingAs($it)
            ->post(route('registration.store', $material), ['material_id' => 'MAT-1', 'sap_code' => 'CODE-1'])
            ->assertForbidden();
        $this->actingAs($it)->get(route('registration.index'))
            ->assertOk()
            ->assertSee('No approved form is waiting');

        // Preparers and approvers cannot open the IT pages.
        $this->actingAs($preparer)->get(route('registration.index'))->assertForbidden();
        $this->actingAs($firstApprover)->get(route('registration.index'))->assertForbidden();
        $this->actingAs($firstApprover)->get(route('registration.show', $material))->assertForbidden();
        $this->actingAs($it)->get(route('approvals.index'))->assertForbidden();

        $this->actingAs($firstApprover)->post(route('approvals.approve', $material));
        $this->actingAs($secondApprover)->post(route('approvals.approve', $material));

        $this->actingAs($it)->get(route('registration.index'))
            ->assertOk()
            ->assertSee('Waiting for SAP registration (1)')
            ->assertSee('Carton 500g');
    }

    public function test_only_it_creates_users_and_picks_their_role(): void
    {
        [$preparer, $firstApprover, $secondApprover, $it] = $this->users();

        // The public "register as a preparer" route is gone.
        $this->get('/register')->assertNotFound();
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Register as a preparer')
            ->assertSee('Accounts are created by IT');

        // Nobody else can manage accounts.
        $this->actingAs($firstApprover)->get(route('users.index'))->assertForbidden();
        $this->actingAs($preparer)->get(route('users.create'))->assertForbidden();
        $this->actingAs($secondApprover)->post(route('users.store'), [
            'name' => 'Sneaky Account',
            'email' => 'sneaky@euromega.com',
            'department' => 'IT',
            'roles' => [User::ROLE_IT],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@euromega.com']);

        // IT sees the accounts and every role option.
        $this->actingAs($it)->get(route('users.index'))
            ->assertOk()
            ->assertSee($preparer->email)
            ->assertSee($firstApprover->email)
            ->assertSee('Approver 1 (first approval)')
            ->assertSee('Approver 2 (second approval)')
            ->assertSee('IT (SAP registration & user management)');
        $this->actingAs($it)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Approver 1 (first approval)')
            ->assertSee('Approver 2 (second approval)')
            ->assertSee('IT (SAP registration &amp; user management)', false)
            ->assertSee('Department')
            ->assertSee('TRADE MARKETING');

        // Only the four workflow roles are accepted.
        $this->actingAs($it)->post(route('users.store'), [
            'name' => 'Bad Role',
            'email' => 'bad.role@euromega.com',
            'department' => 'IT',
            'roles' => ['admin'],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => 'bad.role@euromega.com']);

        // At least one role is required.
        $this->actingAs($it)->post(route('users.store'), [
            'name' => 'No Role',
            'email' => 'no.role@euromega.com',
            'department' => 'IT',
            'roles' => [],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('roles');

        // IT creates each kind of account.
        foreach ([
            'new.preparer@euromega.com' => User::ROLE_PREPARER,
            'new.approver1@euromega.com' => User::ROLE_APPROVER_1,
            'new.approver2@euromega.com' => User::ROLE_APPROVER_2,
            'new.it@euromega.com' => User::ROLE_IT,
        ] as $email => $role) {
            $this->actingAs($it)->post(route('users.store'), [
                'name' => 'New '.$role,
                'email' => $email,
                'department' => 'SALES',
                'roles' => [$role],
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('users.index'));

            $this->assertSame($role, User::where('email', $email)->sole()->role);
        }

        // The duplicate email is refused.
        $this->actingAs($it)->post(route('users.store'), [
            'name' => 'Duplicate',
            'email' => 'new.preparer@euromega.com',
            'department' => 'SALES',
            'roles' => [User::ROLE_PREPARER],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        // Department is required when IT creates an account.
        $this->actingAs($it)->post(route('users.store'), [
            'name' => 'No Department',
            'email' => 'no.department@euromega.com',
            'department' => '',
            'roles' => [User::ROLE_PREPARER],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('department');

        // The new accounts can sign in and land on their own pages.
        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'new.approver2@euromega.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('approvals.index'));
    }

    public function test_material_id_and_sap_code_are_unique_across_forms_and_roles(): void
    {
        [$preparer, $firstApprover, $secondApprover, $it] = $this->users();

        $this->actingAs($preparer)
            ->post(route('requests.store'), $this->payload(['material_id' => 'MAT-1001']))
            ->assertSessionHasNoErrors();

        $first = MaterialRequest::sole();

        // Another preparer cannot reuse the Material ID.
        $otherPreparer = User::factory()->create(['role' => User::ROLE_PREPARER]);
        $this->actingAs($otherPreparer)
            ->post(route('requests.store'), $this->payload(['material_id' => 'MAT-1001']))
            ->assertSessionHasErrors('material_id');
        $this->assertSame(1, MaterialRequest::count());

        // A correction to the same form may keep its own Material ID.
        $this->actingAs($firstApprover)
            ->post(route('approvals.reject', $first), ['comment' => 'Please confirm the Material ID.']);
        $this->actingAs($preparer)
            ->put(route('requests.update', $first), $this->payload([
                'material_id' => 'MAT-1001',
                'resubmission_note' => 'Material ID confirmed.',
            ]))
            ->assertSessionHasNoErrors();

        // IT cannot register another form with a Material ID that is taken.
        $this->actingAs($otherPreparer)
            ->post(route('requests.store'), $this->payload(['material_id' => '']))
            ->assertSessionHasNoErrors();
        $second = MaterialRequest::query()->where('user_id', $otherPreparer->id)->sole();

        $this->actingAs($firstApprover)->post(route('approvals.approve', $second));
        $this->actingAs($secondApprover)->post(route('approvals.approve', $second));

        $this->actingAs($it)
            ->post(route('registration.store', $second), ['material_id' => 'MAT-1001', 'sap_code' => 'CODE-9'])
            ->assertSessionHasErrors('material_id');

        $this->actingAs($it)
            ->post(route('registration.store', $second), ['material_id' => 'MAT-2002', 'sap_code' => 'CODE-9'])
            ->assertRedirect(route('registration.show', $second));

        $this->assertSame('MAT-1001', $first->refresh()->material_id);
        $this->assertSame('MAT-2002', $second->refresh()->material_id);
    }

    public function test_every_form_field_is_optional(): void
    {
        $preparer = User::factory()->create(['role' => User::ROLE_PREPARER]);

        $this->actingAs($preparer)
            ->post(route('requests.store'), [
                'description' => '',
                'material_id' => '',
                'short_text' => '',
                'ref' => '',
                'basic_uom' => '',
                'net_weight' => '',
                'gross_weight' => '',
                'volume' => '',
                'size_dimension' => '',
                'selling_unit' => '',
                'brand' => '',
                'sku_group' => '',
                'vendor' => '',
                'other_vendor' => '',
                'basic_buying_price' => '',
                'remarks' => '',
                'plants' => [],
                'material_types' => [],
                'storage_locations' => [],
                'alternative_uoms' => [
                    ['x' => '', 'aun' => '', 'y' => '', 'bun' => ''],
                    ['x' => '', 'aun' => '', 'y' => '', 'bun' => ''],
                    ['x' => '', 'aun' => '', 'y' => '', 'bun' => ''],
                ],
            ])
            ->assertSessionHasNoErrors();

        $material = MaterialRequest::sole();
        $this->assertNull($material->description);
        $this->assertNull($material->basic_uom);
        $this->assertNull($material->net_weight);
        $this->assertSame([], $material->plants);
        $this->assertSame([], $material->material_types);
        $this->assertSame([], $material->storage_locations);
        $this->assertSame(MaterialRequest::STATUS_PENDING, $material->status);
    }

    public function test_one_account_can_hold_both_approver_roles_and_give_both_approvals(): void
    {
        $preparer = User::factory()->create(['role' => User::ROLE_PREPARER]);
        $approver = User::factory()->create([
            'roles' => [User::ROLE_APPROVER_1, User::ROLE_APPROVER_2],
        ]);

        $this->assertSame([1, 2], $approver->approvesStages());

        $material = $this->submit($preparer);

        // The account sees the form in its queue for the first approval.
        $this->actingAs($approver)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Carton 500g')
            ->assertSee('first and second approval');

        $this->actingAs($approver)
            ->post(route('approvals.approve', $material))
            ->assertRedirect(route('approvals.show', $material));

        $material->refresh();
        $this->assertSame(2, $material->approvalStage());
        $this->assertSame($approver->id, $material->first_approved_by);

        // The same account may now give the second approval.
        $this->actingAs($approver)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Carton 500g');

        $this->actingAs($approver)
            ->post(route('approvals.approve', $material))
            ->assertRedirect(route('approvals.show', $material));

        $material->refresh();
        $this->assertSame(MaterialRequest::STATUS_APPROVED, $material->status);
        $this->assertSame($approver->id, $material->first_approved_by);
        $this->assertSame($approver->id, $material->second_approved_by);
        $this->assertSame(3, $material->approvalStage());
        $this->assertDatabaseHas('material_request_reviews', [
            'material_request_id' => $material->id,
            'user_id' => $approver->id,
            'action' => 'second_approved',
        ]);
    }

    public function test_it_gives_an_account_several_roles_and_can_change_them_later(): void
    {
        [, , , $it] = $this->users();

        $this->actingAs($it)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Roles')
            ->assertSee('Tick every role this person needs.');

        $this->actingAs($it)->post(route('users.store'), [
            'name' => 'Joseph Dual',
            'email' => 'joseph@euro-mega.com',
            'department' => 'FINANCE',
            'roles' => [User::ROLE_APPROVER_1, User::ROLE_APPROVER_2],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $joseph = User::where('email', 'joseph@euro-mega.com')->sole();
        $this->assertSame([User::ROLE_APPROVER_1, User::ROLE_APPROVER_2], $joseph->roles);
        // The legacy single-role column follows the first role.
        $this->assertSame(User::ROLE_APPROVER_1, $joseph->role);
        $this->assertSame([1, 2], $joseph->approvesStages());

        $this->actingAs($it)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Approver 1 (first approval)')
            ->assertSee('Approver 2 (second approval)')
            ->assertSee('Edit roles');

        // Duplicate roles are stored once.
        $joseph->update(['roles' => [User::ROLE_APPROVER_2, User::ROLE_APPROVER_2, User::ROLE_PREPARER]]);
        $this->assertSame([User::ROLE_APPROVER_2, User::ROLE_PREPARER], $joseph->refresh()->roles);
        $this->assertSame(User::ROLE_APPROVER_2, $joseph->role);

        // IT edits the roles of an existing account.
        $this->actingAs($it)->get(route('users.edit', $joseph))
            ->assertOk()
            ->assertSee('Joseph Dual');

        $this->actingAs($it)->put(route('users.update', $joseph), [
            'roles' => [User::ROLE_APPROVER_1],
        ])->assertRedirect(route('users.index'));

        $joseph->refresh();
        $this->assertSame([User::ROLE_APPROVER_1], $joseph->roles);
        $this->assertSame(User::ROLE_APPROVER_1, $joseph->role);

        // IT cannot strip the IT role from their own account.
        $this->actingAs($it)->put(route('users.update', $it), [
            'roles' => [User::ROLE_APPROVER_1],
        ])->assertSessionHasErrors('roles');
        $this->assertTrue($it->refresh()->isIt());

        // Nobody else can edit roles.
        $this->actingAs($joseph)->put(route('users.update', $it), [
            'roles' => [User::ROLE_PREPARER],
        ])->assertForbidden();
        $this->assertTrue($it->refresh()->isIt());
    }
}
