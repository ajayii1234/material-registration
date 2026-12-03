<?php

namespace Tests\Feature;

use App\Models\MaterialRequest;
use App\Models\User;
use App\Notifications\MaterialRequestAwaitingSap;
use App\Notifications\MaterialRequestAwaitingSecondApproval;
use App\Notifications\MaterialRequestRegistered;
use App\Notifications\MaterialRequestSubmitted;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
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
            'plants' => ['D111'],
            'material_types' => ['ZPAC'],
            'storage_locations' => ['PK'],
            'alternative_uoms' => [],
        ];
    }

    public function test_forgot_password_sends_a_reset_link_and_changes_the_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => User::ROLE_PREPARER,
            'email' => 'reset.me@euromega.com',
            'password' => 'old-password',
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Forgot password?');
        $this->get(route('password.request'))->assertOk()->assertSee('Email me a reset link');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        // Unknown emails get the same neutral answer.
        $this->post(route('password.email'), ['email' => 'nobody@euromega.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('brand-new-password', $user->password));

        // The new password is what signs in.
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'brand-new-password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_rejects_a_mismatched_confirmation(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_PREPARER,
            'email' => 'mismatch@euromega.com',
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrors('password');
    }

    public function test_each_workflow_step_emails_the_person_who_acts_next(): void
    {
        Notification::fake();

        $preparer = User::factory()->create(['role' => User::ROLE_PREPARER]);
        $approver1 = User::factory()->create(['role' => User::ROLE_APPROVER_1]);
        $approver2 = User::factory()->create(['role' => User::ROLE_APPROVER_2]);
        $it = User::factory()->create(['role' => User::ROLE_IT]);

        $this->actingAs($preparer)->post(route('requests.store'), $this->payload());
        $material = MaterialRequest::sole();

        Notification::assertSentTo($approver1, MaterialRequestSubmitted::class);
        Notification::assertNotSentTo($approver2, MaterialRequestSubmitted::class);

        $this->actingAs($approver1)->post(route('approvals.approve', $material));

        Notification::assertSentTo($approver2, MaterialRequestAwaitingSecondApproval::class);
        Notification::assertNotSentTo($it, MaterialRequestAwaitingSap::class);

        $this->actingAs($approver2)->post(route('approvals.approve', $material));

        Notification::assertSentTo($it, MaterialRequestAwaitingSap::class);
        Notification::assertNotSentTo($it, MaterialRequestRegistered::class);

        $this->actingAs($it)->post(route('registration.store', $material), [
            'material_id' => 'MAT-1001',
            'sap_code' => 'SAP-1001',
        ]);

        Notification::assertSentTo($preparer, MaterialRequestRegistered::class);
        Notification::assertSentTo($approver1, MaterialRequestRegistered::class);
        Notification::assertSentTo($approver2, MaterialRequestRegistered::class);
        Notification::assertSentTo($it, MaterialRequestRegistered::class);
    }
}
