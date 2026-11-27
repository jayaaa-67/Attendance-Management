<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/employee/dashboard')->assertRedirect(route('login'));
    }

    public function test_employee_can_access_employee_dashboard(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get('/employee/dashboard')
            ->assertOk()
            ->assertSee($employee->name);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee($admin->name);
    }

    public function test_employee_cannot_access_admin_dashboard(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    public function test_admin_cannot_access_employee_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/employee/dashboard')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    public function test_dashboard_redirects_users_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($employee)
            ->get('/dashboard')
            ->assertRedirect(route('employee.dashboard'));
    }

    public function test_root_redirects_users_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($employee)
            ->get('/')
            ->assertRedirect(route('employee.dashboard'));
    }

    public function test_not_found_page_is_in_indonesian(): void
    {
        $this->get('/halaman-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');
    }
}
