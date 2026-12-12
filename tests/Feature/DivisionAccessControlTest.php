<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_divisions(): void
    {
        $this->get(route('divisions.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_create_update_toggle_and_delete_division_login(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('divisions.index'))
            ->assertOk()
            ->assertSee('Akun & Akses Divisi');

        $this->get(route('divisions.create'))
            ->assertOk()
            ->assertSee('Pengaturan Akses Menu yang Diperbolehkan');

        $storeResponse = $this->post(route('divisions.store'), [
            'division_name' => 'Dapur & Produksi',
            'name' => 'Kepala Dapur',
            'email' => 'dapur@yanscateringgroup',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'permissions' => ['orders', 'menus'],
            'is_active' => '1',
        ]);

        $storeResponse->assertRedirect(route('divisions.index'));

        $division = User::where('email', 'dapur@yanscateringgroup')->firstOrFail();

        $this->assertTrue($division->isDivision());
        $this->assertSame('Dapur & Produksi', $division->division_name);
        $this->assertSame(['orders', 'menus'], $division->permissions);
        $this->assertTrue($division->is_active);

        $this->get(route('divisions.edit', $division))
            ->assertOk()
            ->assertSee('Dapur & Produksi');

        $updateResponse = $this->put(route('divisions.update', $division), [
            'division_name' => 'Dapur & Event Wedding',
            'name' => 'Koordinator Dapur',
            'email' => 'dapur@yanscateringgroup',
            'password' => '',
            'password_confirmation' => '',
            'permissions' => ['orders', 'weddings', 'menus'],
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('divisions.index'));

        $division->refresh();
        $this->assertSame('Dapur & Event Wedding', $division->division_name);
        $this->assertSame('Koordinator Dapur', $division->name);
        $this->assertSame(['orders', 'weddings', 'menus'], $division->permissions);

        $this->patch(route('divisions.toggle-status', $division))
            ->assertRedirect();

        $this->assertFalse($division->fresh()->is_active);

        $this->delete(route('divisions.destroy', $division))
            ->assertRedirect(route('divisions.index'));

        $this->assertDatabaseMissing('users', ['id' => $division->id]);
    }

    public function test_admin_cannot_manage_another_admin_via_division_routes(): void
    {
        $admin = User::factory()->create();
        $otherAdmin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('divisions.edit', $otherAdmin))
            ->assertNotFound();
    }

    public function test_creating_division_validates_required_permissions_and_unique_email(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@yanscateringgroup',
        ]);

        $this->actingAs($admin)
            ->post(route('divisions.store'), [
                'division_name' => 'Logistik',
                'name' => 'Staf Logistik',
                'email' => 'logistik@yanscateringgroup',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'permissions' => [],
            ])
            ->assertSessionHasErrors([
                'permissions' => 'Pilih minimal 1 menu yang boleh diakses oleh divisi ini.',
            ]);

        $this->post(route('divisions.store'), [
            'division_name' => 'Logistik',
            'name' => 'Staf Logistik',
            'email' => 'admin@yanscateringgroup',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'permissions' => ['orders'],
        ])->assertSessionHasErrors([
            'email' => 'Email / ID Login ini sudah digunakan oleh akun lain.',
        ]);

        $this->post(route('divisions.store'), [
            'division_name' => 'Logistik',
            'name' => 'Staf Logistik',
            'email' => 'logistik2@yanscateringgroup',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'permissions' => ['invalid_module'],
        ])->assertSessionHasErrors(['permissions.0']);
    }

    public function test_division_user_can_only_access_granted_menus_and_redirects_to_allowed_page_on_login(): void
    {
        $division = User::factory()
            ->division('Event Wedding', ['orders', 'weddings'])
            ->create([
                'email' => 'wedding@yanscateringgroup',
                'password' => 'rahasia123',
            ]);

        // Simulasikan user mengakses '/' sebelum login sehingga intended mengarah ke dashboard
        $this->followingRedirects()->get('/')->assertOk();

        $loginResponse = $this->post('/login', [
            'email' => 'wedding@yanscateringgroup',
            'password' => 'rahasia123',
        ]);

        $loginResponse->assertRedirect(route('orders.index'));
        $this->assertAuthenticatedAs($division);

        // Menu yang diizinkan harus bisa diakses dan sidebar hanya tampilkan menu yang boleh
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesanan')
            ->assertSee('Event Wedding')
            ->assertDontSee('Akun & Akses Divisi');

        $this->get(route('weddings.index'))->assertOk();

        // Menu yang tidak diizinkan harus ditolak (403 Forbidden)
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('customers.index'))->assertForbidden();
        $this->get(route('menus.index'))->assertForbidden();
        $this->get(route('payments.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('divisions.index'))->assertForbidden();
    }

    public function test_inactive_division_cannot_login_and_is_logged_out_when_deactivated(): void
    {
        $inactive = User::factory()
            ->division('Kasir', ['payments'])
            ->inactive()
            ->create([
                'email' => 'kasir-nonaktif@yanscateringgroup',
                'password' => 'rahasia123',
            ]);

        $this->post('/login', [
            'email' => 'kasir-nonaktif@yanscateringgroup',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors([
            'email' => 'Akun divisi ini sedang dinonaktifkan oleh Admin.',
        ]);
        $this->assertGuest();

        // Aktifkan lalu login, kemudian nonaktifkan saat sesi berjalan
        $inactive->update(['is_active' => true]);

        $this->post('/login', [
            'email' => 'kasir-nonaktif@yanscateringgroup',
            'password' => 'rahasia123',
        ])->assertRedirect(route('payments.index'));

        $inactive->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->get(route('payments.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
