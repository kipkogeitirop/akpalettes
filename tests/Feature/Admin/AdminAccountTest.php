<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    public function test_admin_can_view_their_account_details(): void
    {
        $admin = User::factory()->create([
            'name' => 'Aloknanda Kundu',
            'email' => 'admin@example.com',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->get('/admin/account')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Account')
                ->where('user.name', 'Aloknanda Kundu')
                ->where('user.email', 'admin@example.com'));
    }

    public function test_admin_can_change_their_email_and_password(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->put('/admin/account', [
                'email' => 'nanda@akpalettes.com',
                'current_password' => 'password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirectToRoute('admin.account.edit')
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('nanda@akpalettes.com', $admin->email);
        $this->assertTrue(Hash::check('new-secure-password', $admin->password));
    }

    public function test_admin_can_change_email_without_changing_their_password(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();
        $currentPassword = $admin->password;

        $this->actingAs($admin)
            ->put('/admin/account', [
                'email' => 'nanda@akpalettes.com',
                'current_password' => 'password',
            ])
            ->assertRedirectToRoute('admin.account.edit')
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('nanda@akpalettes.com', $admin->email);
        $this->assertSame($currentPassword, $admin->password);
    }

    public function test_admin_can_keep_their_current_email_without_changing_their_password(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();
        $currentPassword = $admin->password;

        $this->actingAs($admin)
            ->put('/admin/account', [
                'email' => 'admin@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirectToRoute('admin.account.edit')
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertSame($currentPassword, $admin->password);
    }

    public function test_account_update_rejects_an_incorrect_current_password_without_saving(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from('/admin/account')
            ->put('/admin/account', [
                'email' => 'nanda@akpalettes.com',
                'current_password' => 'incorrect-password',
            ])
            ->assertRedirect('/admin/account')
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => 'admin@example.com',
        ]);
    }

    public function test_account_update_rejects_an_email_used_by_another_user(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();
        User::factory()->create(['email' => 'collector@example.com']);

        $this->actingAs($admin)
            ->from('/admin/account')
            ->put('/admin/account', [
                'email' => 'collector@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect('/admin/account')
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => 'admin@example.com',
        ]);
    }

    public function test_account_update_rejects_a_password_shorter_than_eight_characters(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from('/admin/account')
            ->put('/admin/account', [
                'email' => 'admin@example.com',
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect('/admin/account')
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }

    public function test_account_update_rejects_a_password_that_is_not_confirmed(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from('/admin/account')
            ->put('/admin/account', [
                'email' => 'admin@example.com',
                'current_password' => 'password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'different-secure-password',
            ])
            ->assertRedirect('/admin/account')
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }

    public function test_guests_are_redirected_from_account_routes(): void
    {
        $this->get('/admin/account')
            ->assertRedirectToRoute('login');

        $this->put('/admin/account', [])
            ->assertRedirectToRoute('login');
    }

    public function test_non_admin_users_are_forbidden_from_account_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/account')
            ->assertForbidden();
    }
}
