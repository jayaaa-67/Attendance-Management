<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_only_employee_accounts(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['name' => 'Budi Karyawan']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Lain']);

        $this->actingAs($admin)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertDontSee($otherAdmin->name);
    }

    public function test_admin_can_create_an_employee_with_employee_role(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Karyawan Baru',
            'email' => 'baru@example.com',
            'nip' => 'KRY-100',
            'jabatan' => 'Staff',
            'no_hp' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response
            ->assertRedirect(route('admin.employees.index'))
            ->assertSessionHas('success');

        $employee = User::where('email', 'baru@example.com')->firstOrFail();

        $this->assertSame(Role::Karyawan, $employee->role);
        $this->assertTrue(Hash::check('password123', $employee->password));
    }

    public function test_employee_email_must_be_unique_including_soft_deleted_users(): void
    {
        $admin = $this->admin();
        $deleted = User::factory()->create(['email' => 'lama@example.com']);
        $deleted->delete();

        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Karyawan Baru',
            'email' => 'lama@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);
    }

    public function test_employee_nip_must_be_unique_including_soft_deleted_users(): void
    {
        $admin = $this->admin();
        $deleted = User::factory()->create(['nip' => 'KRY-200']);
        $deleted->delete();

        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Karyawan Baru',
            'email' => 'baru@example.com',
            'nip' => 'KRY-200',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['nip' => 'NIP sudah digunakan.']);
    }

    public function test_admin_can_update_an_employee(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'nip' => 'KRY-300',
            'jabatan' => 'Supervisor',
            'no_hp' => '081200000000',
        ]);

        $response
            ->assertRedirect(route('admin.employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();

        $this->assertSame('Nama Baru', $employee->name);
        $this->assertSame('baru@example.com', $employee->email);
        $this->assertSame('KRY-300', $employee->nip);
    }

    public function test_update_allows_employee_to_keep_their_own_email(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['email' => 'tetap@example.com']);

        $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => 'Nama Diperbarui',
            'email' => 'tetap@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Diperbarui', $employee->refresh()->name);
    }

    public function test_update_rejects_email_used_by_another_employee(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['email' => 'satu@example.com']);
        User::factory()->create(['email' => 'dua@example.com']);

        $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => $employee->name,
            'email' => 'dua@example.com',
        ])->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);
    }

    public function test_admin_can_reset_employee_password_and_new_password_can_be_used_to_login(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['email' => 'reset@example.com']);

        $this->actingAs($admin)->patch(route('admin.employees.reset-password', $employee), [
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('admin.employees.index'))->assertSessionHas('success');

        $employee->refresh();
        $this->assertTrue(Hash::check('password-baru', $employee->password));

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'reset@example.com',
            'password' => 'password-baru',
        ])->assertRedirect(route('employee.dashboard'));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_reset_password_requires_minimum_length_and_confirmation(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.employees.reset-password', $employee), [
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['password'])
            ->assertSessionHas('reset_password_employee_id', $employee->id);

        $this->assertTrue(Hash::check('password', $employee->refresh()->password));
    }

    public function test_admin_can_soft_delete_employee_and_deleted_employee_cannot_login(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['email' => 'hapus@example.com']);

        $this->actingAs($admin)
            ->delete(route('admin.employees.destroy', $employee))
            ->assertRedirect(route('admin.employees.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $employee->id]);

        $this->actingAs($admin)
            ->get(route('admin.employees.index'))
            ->assertDontSee('hapus@example.com');

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'hapus@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => 'Akun ini sudah dinonaktifkan. Silakan hubungi admin.']);

        $this->assertGuest();
    }

    public function test_admin_cannot_delete_another_admin(): void
    {
        $admin = $this->admin();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.employees.destroy', $otherAdmin))
            ->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $otherAdmin->id]);
    }

    public function test_employee_cannot_access_employee_management_routes(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('admin.employees.index'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->get(route('admin.employees.create'))
            ->assertForbidden();
    }

    public function test_search_filters_by_name_email_or_nip(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com', 'nip' => 'KRY-001']);
        User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com', 'nip' => 'KRY-002']);

        $this->actingAs($admin)
            ->get(route('admin.employees.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->actingAs($admin)
            ->get(route('admin.employees.index', ['search' => 'KRY-002']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.employees.index', ['search' => 'siti@example.com']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_pagination_uses_ten_items_and_preserves_search_query(): void
    {
        $admin = $this->admin();

        foreach (range(1, 11) as $number) {
            User::factory()->create([
                'name' => 'Budi '.$number,
                'email' => 'budi'.$number.'@example.com',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.employees.index', [
            'search' => 'Budi',
            'page' => 2,
        ]));

        $response->assertOk();

        $employees = $response->viewData('employees');

        $this->assertSame(11, $employees->total());
        $this->assertSame(1, $employees->count());
        $this->assertStringContainsString('search=Budi', $employees->url(1));
    }
}
