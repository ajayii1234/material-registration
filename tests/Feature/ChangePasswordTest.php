<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_can_change_its_own_password_from_the_portal(): void
    {
        foreach ([
            User::ROLE_PREPARER,
            User::ROLE_APPROVER_1,
            User::ROLE_APPROVER_2,
            User::ROLE_IT,
        ] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'email' => $role.'@euromega.com',
                'password' => 'current-password',
            ]);

            $this->actingAs($user)
                ->get(route('password.change'))
                ->assertOk()
                ->assertSee('Change password')
                ->assertSee($user->email);

            $this->actingAs($user)
                ->post(route('password.change.store'), [
                    'current_password' => 'current-password',
                    'password' => 'brand-new-password',
                    'password_confirmation' => 'brand-new-password',
                ])
                ->assertRedirect(route('password.change'))
                ->assertSessionHas('status');

            $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));

            // The new password is the one that signs in.
            $this->post(route('logout'));
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'brand-new-password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    public function test_a_wrong_current_password_or_mismatched_confirmation_is_rejected(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_PREPARER,
            'password' => 'current-password',
        ]);

        $this->actingAs($user)
            ->from(route('password.change'))
            ->post(route('password.change.store'), [
                'current_password' => 'not-my-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertRedirect(route('password.change'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from(route('password.change'))
            ->post(route('password.change.store'), [
                'current_password' => 'current-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_a_guest_is_sent_to_the_sign_in_page(): void
    {
        $this->get(route('password.change'))->assertRedirect(route('login'));
    }
}
