<?php

namespace Tests\Feature;

use App\Models\Jurnal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminJurnalTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function postAsAdmin(User $admin, array $payload)
    {
        return $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->post(route('admin.jurnal.store'), array_merge($payload, ['_token' => 'test-token']));
    }

    public function test_admin_can_create_first_jurnal_with_only_start_date_and_auto_7_days(): void
    {
        $admin = $this->createAdmin();

        $response = $this->postAsAdmin($admin, [
            'nama' => 'Minggu 1',
            'tanggal_mulai' => '2026-12-07', // Senin
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $jurnal = Jurnal::first();
        $this->assertNotNull($jurnal);
        $this->assertSame('Minggu 1', $jurnal->nama);
        $this->assertSame('2026-12-07', $jurnal->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-13', $jurnal->tanggal_akhir->toDateString()); // Minggu (7 hari)
    }

    public function test_admin_can_create_next_jurnal_with_only_nama(): void
    {
        $admin = $this->createAdmin();

        Jurnal::create([
            'nama' => 'Minggu 1',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_akhir' => '2026-12-13',
            'is_confirmed' => false,
            'created_by' => $admin->id,
        ]);

        $response = $this->postAsAdmin($admin, [
            'nama' => 'Minggu 2',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $jurnal2 = Jurnal::where('nama', 'Minggu 2')->first();
        $this->assertNotNull($jurnal2);
        $this->assertSame('2026-12-14', $jurnal2->tanggal_mulai->toDateString()); // Senin berikutnya
        $this->assertSame('2026-12-20', $jurnal2->tanggal_akhir->toDateString()); // Minggu berikutnya
    }

    public function test_first_jurnal_requires_tanggal_mulai(): void
    {
        $admin = $this->createAdmin();

        $response = $this->postAsAdmin($admin, [
            'nama' => 'Minggu 1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['tanggal_mulai']);
        $this->assertSame(0, Jurnal::count());
    }

    public function test_manual_tanggal_mulai_prevents_overlapping_jurnal(): void
    {
        $admin = $this->createAdmin();

        Jurnal::create([
            'nama' => 'Minggu 1',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_akhir' => '2026-12-13',
            'is_confirmed' => false,
            'created_by' => $admin->id,
        ]);

        $response = $this->postAsAdmin($admin, [
            'nama' => 'Minggu Bentrok',
            'tanggal_mulai' => '2026-12-10',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['tanggal_mulai']);
        $this->assertSame(1, Jurnal::count());
    }

    public function test_admin_index_shows_next_jurnal_form_when_jurnal_exists(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.jurnal.index'))
            ->assertOk()
            ->assertSee('Buat Jurnal Baru');

        Jurnal::create([
            'nama' => 'Minggu 1',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_akhir' => '2026-12-13',
            'is_confirmed' => false,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('admin.jurnal.index'))
            ->assertOk()
            ->assertSee('Buat Jurnal Selanjutnya')
            ->assertSee('14 Des 2026')
            ->assertSee('20 Des 2026');
    }
}
