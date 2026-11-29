<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_viewed_and_updated_without_changing_role(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('profile.edit'))->assertOk();

        $this->put(route('profile.update'), [
            'name' => 'Updated Customer', 'email' => $customer->email,
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id, 'name' => 'Updated Customer', 'role' => 'customer',
        ]);
    }

    public function test_password_change_requires_correct_current_password_and_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user);

        $this->from(route('profile.edit'))->put(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email,
            'current_password' => 'wrong-password', 'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('profile.edit'))->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->from(route('profile.edit'))->put(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email,
            'current_password' => 'old-password', 'password' => 'new-password',
            'password_confirmation' => 'mismatch',
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->put(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email,
            'current_password' => 'old-password', 'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('profile.edit'));
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_profile_rejects_passwords_outside_bcrypt_limits_without_changing_account(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $originalHash = $user->password;
        $this->actingAs($user);

        foreach ([str_repeat('a', 73), str_repeat('é', 37), "valid-pass\0word"] as $password) {
            $this->from(route('profile.edit'))->put(route('profile.update'), [
                'name' => 'Should not be saved', 'email' => $user->email,
                'current_password' => 'old-password',
                'password' => $password, 'password_confirmation' => $password,
            ])->assertRedirect(route('profile.edit'))->assertSessionHasErrors('password');

            $this->assertSame($originalHash, $user->fresh()->password);
            $this->assertNotSame('Should not be saved', $user->fresh()->name);
        }
    }

    public function test_profile_accepts_72_byte_passwords_that_can_be_used_to_log_in(): void
    {
        foreach ([str_repeat('a', 72), str_repeat('é', 36)] as $password) {
            $user = User::factory()->create(['password' => 'old-password']);
            $this->actingAs($user)->put(route('profile.update'), [
                'name' => $user->name, 'email' => $user->email,
                'current_password' => 'old-password',
                'password' => $password, 'password_confirmation' => $password,
            ])->assertSessionHasNoErrors();

            $this->assertTrue(Hash::check($password, $user->fresh()->password));
            $this->post(route('logout'));
            $this->post(route('login'), ['email' => $user->email, 'password' => $password])
                ->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }
    public function test_customer_cannot_access_user_management_and_admin_can_manage_roles(): void
    {
        $target = User::factory()->create(['role' => 'customer']);
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('admin.users.index'))->assertRedirect('/');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee('Khu vực quản trị');
        $this->get(route('admin.users.edit', $target))->assertOk();

        $this->put(route('admin.users.update', $target), [
            'name' => $target->name, 'email' => $target->email, 'role' => 'admin',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'admin']);

        $this->put(route('admin.users.update', $target), [
            'name' => $target->name, 'email' => $target->email, 'role' => 'customer',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'customer']);
    }

    public function test_admin_can_view_customer_order_history_and_completed_order_total(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $completed = Order::create([
            'user_id' => $customer->id, 'customer_name' => $customer->name,
            'phone' => '0900000000', 'address' => 'Demo address', 'total_amount' => '1250.50',
            'status' => 'completed',
        ]);
        OrderItem::create([
            'order_id' => $completed->id, 'product_name' => 'Demo shoe', 'quantity' => 1,
            'unit_price' => '1250.50', 'subtotal' => '1250.50',
        ]);
        Order::create([
            'user_id' => $customer->id, 'customer_name' => $customer->name,
            'phone' => '0900000000', 'address' => 'Demo address', 'total_amount' => '500.00',
            'status' => 'cancelled',
        ]);

        $this->actingAs($admin)->get(route('admin.users.show', $customer))
            ->assertOk()
            ->assertSee('Demo shoe')
            ->assertSee('1.250,50')
            ->assertSee('Tổng số đơn hàng')
            ->assertSee('2');

        $this->actingAs($customer)->get(route('admin.users.show', $customer))->assertRedirect('/');
    }

    public function test_last_admin_cannot_be_demoted_or_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->from(route('admin.users.edit', $admin))->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'customer',
        ])->assertRedirect(route('admin.users.edit', $admin))->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);

        $this->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_database_seeder_does_not_create_or_promote_a_default_admin(): void
    {
        $existing = User::factory()->create([
            'name' => 'Existing account', 'email' => 'admin@gmail.com', 'role' => 'customer',
        ]);

        $this->seed();

        $this->assertDatabaseHas('users', [
            'id' => $existing->id, 'email' => 'admin@gmail.com', 'role' => 'customer',
        ]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_can_demote_another_admin_while_one_admin_remains(): void
    {
        $actingAdmin = User::factory()->create(['role' => 'admin']);
        $targetAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($actingAdmin);

        $this->put(route('admin.users.update', $targetAdmin), [
            'name' => $targetAdmin->name, 'email' => $targetAdmin->email, 'role' => 'customer',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['id' => $actingAdmin->id, 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['id' => $targetAdmin->id, 'role' => 'customer']);
    }
}
