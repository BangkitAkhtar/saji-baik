<?php

namespace Tests\Feature;

use App\Models\Meal;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OutletManagerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_assigns_one_outlet_and_can_remove_the_assignment(): void
    {
        $outlet = Outlet::factory()->create(['name' => 'Dapur Barat']);
        $admin = User::factory()->create(['is_admin' => true]);
        $data = ['name' => 'Laras', 'email' => 'laras@example.test', 'role' => 'manager', 'account_status' => 'active', 'password' => 'Password!123', 'password_confirmation' => 'Password!123'];
        $this->actingAs($admin)->get(route('admin.customers.create'))->assertOk()->assertSee('Manager Outlet')->assertSee('Dapur Barat');
        $this->post(route('admin.customers.store'), $data)->assertSessionHasErrors(['managed_outlet_id' => 'Pilih outlet yang akan dikelola.']);
        $this->post(route('admin.customers.store'), $data + ['managed_outlet_id' => 999])->assertSessionHasErrors('managed_outlet_id');
        $this->post(route('admin.customers.store'), $data + ['managed_outlet_id' => $outlet->id])->assertRedirect(route('admin.customers.index'));
        $manager = User::whereEmail($data['email'])->firstOrFail();
        $this->assertFalse($manager->is_admin);
        $this->assertSame($outlet->id, $manager->managed_outlet_id);
        $this->get(route('admin.customers.index', ['role' => 'manager']))->assertOk()->assertSee('Laras')->assertSee('Dapur Barat')->assertDontSee($admin->email);
        $this->get(route('admin.customers.index', ['role' => 'customer']))->assertDontSee('Laras');
        $this->get(route('admin.customers.edit', $manager))->assertOk()->assertSee('value="manager" selected', false);
        $this->put(route('admin.customers.update', $manager), ['role' => 'customer', 'managed_outlet_id' => $outlet->id] + $data)->assertRedirect(route('admin.customers.index'));
        $this->assertNull($manager->refresh()->managed_outlet_id);
        $this->actingAs($manager)->get(route('admin.index'))->assertForbidden();
    }

    public function test_reassignment_replaces_the_previous_outlet_and_revokes_old_sessions(): void
    {
        $this->freezeTime();
        $old = Meal::factory()->create();
        $next = Meal::factory()->create();
        $manager = User::factory()->create(['managed_outlet_id' => $old->outlet_id]);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $manager->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))->put(route('admin.customers.update', $manager), [
            'name' => $manager->name, 'email' => $manager->email, 'role' => 'manager',
            'managed_outlet_id' => $next->outlet_id, 'account_status' => 'active',
        ])->assertRedirect(route('admin.customers.index'));
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
        $this->actingAs($manager->refresh())->get(route('admin.edit', $old))->assertNotFound();
        $this->get(route('admin.edit', $next))->assertOk();
    }

    public function test_registration_cannot_grant_manager_access(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pelanggan', 'email' => 'test@example.test', 'phone' => '081234567890',
            'password' => 'Password!123', 'password_confirmation' => 'Password!123',
            'role' => 'manager', 'managed_outlet_id' => Outlet::factory()->create()->id,
        ])->assertRedirect(route('menu.index'));
        $this->get(route('admin.index'))->assertForbidden();
    }

    public function test_manager_can_sign_in_and_change_own_password_but_cannot_administer_the_site(): void
    {
        $manager = User::factory()->create(['managed_outlet_id' => Outlet::factory(), 'password' => 'Password!123']);
        $this->post(route('admin.login.store'), ['email' => $manager->email, 'password' => 'Password!123'])->assertRedirect(route('admin.index'));
        $this->get(route('admin.index'))->assertOk()->assertSee('Manager Outlet')->assertSee($manager->managedOutlet->name)
            ->assertDontSee(route('admin.customers.index'))->assertDontSee(route('admin.outlets.index'))->assertDontSee(route('admin.creators'));
        foreach (['admin.customers.index', 'admin.outlets.index', 'admin.creators'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->post(route('admin.customers.store'), ['role' => 'admin'])->assertForbidden();
        $this->put(route('admin.outlets.update', $manager->managedOutlet))->assertForbidden();
        $this->put(route('admin.password.update'), ['current_password' => 'Password!123', 'password' => 'NewPassword!123', 'password_confirmation' => 'NewPassword!123'])->assertRedirect(route('admin.password.edit'));
        $this->assertTrue(Hash::check('NewPassword!123', $manager->refresh()->password));
    }

    public function test_inactive_outlet_blocks_management_even_with_existing_session(): void
    {
        $outlet = Outlet::factory()->create(['is_active' => false]);
        $manager = User::factory()->create(['managed_outlet_id' => $outlet->id, 'password' => 'Password!123']);
        $this->post(route('admin.login.store'), ['email' => $manager->email, 'password' => 'Password!123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($manager)->get(route('admin.orders'))->assertForbidden();
    }

    public function test_dashboard_lists_reports_and_csv_are_limited_to_the_assigned_outlet(): void
    {
        $this->travelTo(today()->setTime(14, 0));
        $own = Meal::factory()->create(['stock' => 7]);
        $other = Meal::factory()->create(['name' => 'Menu luar', 'outlet_id' => Outlet::factory()->create(['name' => 'Dapur luar'])->id]);
        $order = Order::factory()->for($own)->create(['status' => 'completed', 'completed_at' => now(), 'quantity' => 2, 'total_price' => 24000]);
        $foreign = Order::factory()->for($other)->create(['status' => 'completed', 'completed_at' => now(), 'quantity' => 3, 'total_price' => 36000]);
        Order::factory()->for($other)->create(['status' => 'missed', 'missed_at' => now()]);
        $this->actingAs(User::factory()->create(['managed_outlet_id' => $own->outlet_id]));
        $this->get(route('admin.index'))->assertOk()->assertSee($order->code)->assertDontSee($foreign->code)
            ->assertViewHas('stats', fn ($stats) => $stats['orders'] === 1 && $stats['stock'] == 7 && $stats['revenue'] == 24000)
            ->assertViewHas('week', fn ($week) => $week->last()['portions'] === 2);
        $this->get(route('admin.orders', ['outlet' => $other->outlet_id]))->assertDontSee($foreign->code)->assertDontSee('Dapur luar');
        foreach (['admin.meals', 'admin.copy.create', 'admin.create'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('Menu luar')->assertDontSee('Dapur luar');
        }
        $this->get(route('admin.reports'))->assertOk()->assertDontSee('Dapur luar')->assertViewHas('missed', 0)
            ->assertViewHas('metrics', fn ($metrics) => $metrics['orders'] === 1 && $metrics['portions'] == 2 && $metrics['revenue'] == 24000);
        $csv = $this->get(route('admin.reports.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString(today()->toDateString().',1,2,24000', $csv);
    }

    public function test_manager_can_process_only_own_outlet_orders_and_copy_only_own_meals(): void
    {
        $this->freezeTime();
        $own = Meal::factory()->create();
        $other = Meal::factory()->create();
        $order = Order::factory()->for($own)->create();
        $foreign = Order::factory()->for($other)->create();
        $this->actingAs(User::factory()->create(['managed_outlet_id' => $own->outlet_id]));
        $this->post(route('admin.status', $foreign), ['status' => 'cancelled'])->assertNotFound();
        $this->assertSame('pending', $foreign->refresh()->status);
        $this->assertSame(10, $other->refresh()->stock);
        $this->post(route('admin.status', $order), ['status' => 'ready'])->assertRedirect();
        $this->assertSame('ready', $order->refresh()->status);
        $copy = ['target_date' => today()->addDay()->toDateString(), 'stock' => 15];
        $this->post(route('admin.copy.store'), $copy + ['meal_ids' => [$own->id, $other->id]])->assertSessionHasErrors('meal_ids.1');
        $this->assertDatabaseCount('meals', 2);
        $this->post(route('admin.copy.store'), $copy + ['meal_ids' => [$own->id]])->assertRedirect();
        $this->assertDatabaseHas('meals', ['source_meal_id' => $own->id, 'outlet_id' => $own->outlet_id, 'stock' => 15]);
    }

    public function test_manager_cannot_move_create_or_edit_meals_across_outlets(): void
    {
        $this->freezeTime();
        $own = Meal::factory()->create();
        $other = Meal::factory()->create();
        $data = $own->only(['name', 'description', 'category', 'price', 'stock', 'pickup_start', 'pickup_end', 'allergens', 'calories', 'protein', 'image'])
            + ['components_text' => 'Nasi, Ayam', 'available_date' => today()->toDateString(), 'is_active' => 1];
        $this->actingAs(User::factory()->create(['managed_outlet_id' => $own->outlet_id]));
        $this->get(route('admin.edit', $other))->assertNotFound();
        $this->put(route('admin.update', $other), $data + ['outlet_id' => $own->outlet_id])->assertNotFound();
        $this->put(route('admin.update', $own), $data + ['outlet_id' => $other->outlet_id])->assertSessionHasErrors('outlet_id');
        $this->post(route('admin.store'), $data + ['outlet_id' => $other->outlet_id])->assertSessionHasErrors('outlet_id');
        $this->assertDatabaseCount('meals', 2);
        $this->post(route('admin.store'), ['outlet_id' => $own->outlet_id, 'name' => 'Saji Baru'] + $data)->assertRedirect();
        $this->assertDatabaseHas('meals', ['name' => 'Saji Baru', 'outlet_id' => $own->outlet_id]);
        $this->put(route('admin.update', $own), ['outlet_id' => $own->outlet_id, 'stock' => 17] + $data)->assertRedirect();
        $this->assertSame(17, $own->refresh()->stock);
    }
}
