<?php

namespace Tests\Feature;

use App\Models\Keterlambatan;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSiswaTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createRayon(string $nama = 'Ciawi 1'): Rayon
    {
        $ps = User::create([
            'name' => 'PS ' . $nama,
            'email' => strtolower(str_replace(' ', '', $nama)) . '@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PS,
        ]);

        return Rayon::create([
            'nama_rayon' => $nama,
            'ps_id' => $ps->id,
        ]);
    }

    public function test_admin_can_view_student_management_page(): void
    {
        $admin = $this->createAdmin();
        $rayon = $this->createRayon();

        User::create([
            'name' => 'Andi Siswa',
            'email' => 'andi@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.siswa.index'));

        $response->assertOk();
        $response->assertSee('Andi Siswa');
        $response->assertSee('Ciawi 1');
    }

    public function test_admin_can_add_new_student(): void
    {
        $admin = $this->createAdmin();
        $rayon = $this->createRayon();

        $response = $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->post(route('admin.siswa.store'), [
                '_token' => 'test-token',
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'rayon_id' => $rayon->id,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect(route('admin.siswa.index'));
        $response->assertSessionHasNoErrors();

        $siswa = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($siswa);
        $this->assertSame('Budi Santoso', $siswa->name);
        $this->assertSame(User::ROLE_SISWA, $siswa->role);
        $this->assertSame($rayon->id, $siswa->rayon_id);
        $this->assertTrue(Hash::check('rahasia123', $siswa->password));
        $this->assertDatabaseHas('tb_murids', [
            'user_id' => $siswa->id,
            'rayon_id' => $rayon->id,
        ]);
    }

    public function test_admin_cannot_add_student_with_duplicate_email(): void
    {
        $admin = $this->createAdmin();
        $rayon = $this->createRayon();

        User::create([
            'name' => 'Existing Siswa',
            'email' => 'sama@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->post(route('admin.siswa.store'), [
                '_token' => 'test-token',
                'name' => 'Siswa Baru',
                'email' => 'sama@example.com',
                'rayon_id' => $rayon->id,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email']);
        $this->assertSame(1, User::where('role', User::ROLE_SISWA)->count());
    }

    public function test_admin_can_update_and_delete_student(): void
    {
        $admin = $this->createAdmin();
        $rayon1 = $this->createRayon('Ciawi 1');
        $rayon2 = $this->createRayon('Ciawi 2');

        $siswa = User::create([
            'name' => 'Citra',
            'email' => 'citra@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon1->id,
        ]);

        $updateResponse = $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->put(route('admin.siswa.update', $siswa->id), [
                '_token' => 'test-token',
                'name' => 'Citra Dewi',
                'email' => 'citradewi@example.com',
                'rayon_id' => $rayon2->id,
                'password' => '',
            ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();

        $siswa->refresh();
        $this->assertSame('Citra Dewi', $siswa->name);
        $this->assertSame('citradewi@example.com', $siswa->email);
        $this->assertSame($rayon2->id, $siswa->rayon_id);
        $this->assertTrue(Hash::check('password', $siswa->password));

        $deleteResponse = $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->delete(route('admin.siswa.destroy', $siswa->id), [
                '_token' => 'test-token',
            ]);

        $deleteResponse->assertRedirect();
        $this->assertNull(User::find($siswa->id));
    }

    public function test_non_admin_cannot_access_student_management(): void
    {
        $rayon = $this->createRayon();
        $siswa = User::create([
            'name' => 'Siswa Biasa',
            'email' => 'siswa@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);

        $this->actingAs($siswa)
            ->get(route('admin.siswa.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_student_detail_with_rayon_and_keterlambatan(): void
    {
        $admin = $this->createAdmin();
        $rayon = $this->createRayon('Ciawi 1');

        $siswa = User::create([
            'name' => 'Dewi Detail',
            'email' => 'dewi.detail@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);

        Keterlambatan::create([
            'siswa_id' => $siswa->id,
            'ps_id' => $rayon->ps_id,
            'rayon_id' => $rayon->id,
            'tanggal' => '2026-12-10',
            'jam' => '07:20',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.siswa.show', $siswa->id));

        $response->assertOk();
        $response->assertSee('Dewi Detail');
        $response->assertSee('dewi.detail@example.com');
        $response->assertSee('Ciawi 1');
        $response->assertSee('1 kali');
        $response->assertSee('07:20');
    }
}
