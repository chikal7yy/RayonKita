<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\InfakTransaksi;
use App\Models\Murid;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PettyCashAndBendaharaTest extends TestCase
{
    use RefreshDatabase;

    private function setupRayonWithUsers(): array
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $psUser = User::create([
            'name' => 'Pak Dimas',
            'email' => 'dimas@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PS,
        ]);
        $guru = Guru::create(['user_id' => $psUser->id]);

        $rayon = Rayon::create([
            'nama_rayon' => 'Ciawi 1',
            'ps_id' => $psUser->id,
        ]);

        $siswa1User = User::create([
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);
        $murid1 = Murid::create([
            'user_id' => $siswa1User->id,
            'rayon_id' => $rayon->id,
            'is_bendahara' => false,
        ]);

        $siswa2User = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_SISWA,
            'rayon_id' => $rayon->id,
        ]);
        $murid2 = Murid::create([
            'user_id' => $siswa2User->id,
            'rayon_id' => $rayon->id,
            'is_bendahara' => false,
        ]);

        return compact('admin', 'psUser', 'guru', 'rayon', 'siswa1User', 'murid1', 'siswa2User', 'murid2');
    }

    public function test_ps_can_assign_and_revoke_bendahara(): void
    {
        $data = $this->setupRayonWithUsers();

        $this->actingAs($data['psUser'])
            ->withSession(['_token' => 't'])
            ->post(route('ps.bendahara.assign'), [
                '_token' => 't',
                'rayon_id' => $data['rayon']->id,
                'murid_id' => $data['murid1']->id,
            ])
            ->assertRedirect();

        $this->assertTrue($data['murid1']->fresh()->is_bendahara);

        // Assigning another student revokes the previous one
        $this->actingAs($data['psUser'])
            ->withSession(['_token' => 't'])
            ->post(route('ps.bendahara.assign'), [
                '_token' => 't',
                'rayon_id' => $data['rayon']->id,
                'murid_id' => $data['murid2']->id,
            ])
            ->assertRedirect();

        $this->assertFalse($data['murid1']->fresh()->is_bendahara);
        $this->assertTrue($data['murid2']->fresh()->is_bendahara);

        $this->actingAs($data['psUser'])
            ->withSession(['_token' => 't'])
            ->delete(route('ps.bendahara.revoke', $data['murid2']->id), ['_token' => 't'])
            ->assertRedirect();

        $this->assertFalse($data['murid2']->fresh()->is_bendahara);
    }

    public function test_non_bendahara_siswa_cannot_access_bendahara_petty_cash(): void
    {
        $data = $this->setupRayonWithUsers();

        $this->actingAs($data['siswa1User'])
            ->get(route('siswa.bendahara.infak.index'))
            ->assertForbidden();
    }

    public function test_bendahara_can_manage_petty_cash_infak_with_saldo_validation(): void
    {
        $data = $this->setupRayonWithUsers();
        $data['murid1']->update(['is_bendahara' => true]);

        // Pemasukan Pagi Berbagi 25.000
        $this->actingAs($data['siswa1User'])
            ->withSession(['_token' => 't'])
            ->post(route('siswa.bendahara.infak.store'), [
                '_token' => 't',
                'jenis_infak' => InfakTransaksi::INFAK_PAGI_BERBAGI,
                'tipe_transaksi' => InfakTransaksi::TIPE_MASUK,
                'murid_id' => $data['murid2']->id,
                'guru_id' => $data['guru']->id,
                'nominal' => 25000,
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Infak Pagi Berbagi Budi',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(25000.0, InfakTransaksi::hitungSaldo($data['rayon']->id, InfakTransaksi::INFAK_PAGI_BERBAGI));

        // Pengeluaran melebihi saldo harus ditolak
        $this->actingAs($data['siswa1User'])
            ->withSession(['_token' => 't'])
            ->post(route('siswa.bendahara.infak.store'), [
                '_token' => 't',
                'jenis_infak' => InfakTransaksi::INFAK_PAGI_BERBAGI,
                'tipe_transaksi' => InfakTransaksi::TIPE_KELUAR,
                'guru_id' => $data['guru']->id,
                'nominal' => 50000,
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Penyaluran berlebih',
            ])
            ->assertSessionHasErrors('nominal');

        // Pengeluaran sesuai saldo berhasil
        $this->actingAs($data['siswa1User'])
            ->withSession(['_token' => 't'])
            ->post(route('siswa.bendahara.infak.store'), [
                '_token' => 't',
                'jenis_infak' => InfakTransaksi::INFAK_PAGI_BERBAGI,
                'tipe_transaksi' => InfakTransaksi::TIPE_KELUAR,
                'guru_id' => $data['guru']->id,
                'nominal' => 10000,
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Penyaluran Pagi Berbagi',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(15000.0, InfakTransaksi::hitungSaldo($data['rayon']->id, InfakTransaksi::INFAK_PAGI_BERBAGI));

        // Admin & PS & Siswa pages render cleanly
        $this->actingAs($data['admin'])->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($data['admin'])->get(route('admin.infak.index'))->assertOk();
        $this->actingAs($data['psUser'])->get(route('ps.dashboard'))->assertOk();
        $this->actingAs($data['psUser'])->get(route('ps.infak.index'))->assertOk();
        $this->actingAs($data['siswa2User'])->get(route('siswa.dashboard'))->assertOk();
        $this->actingAs($data['siswa2User'])->get(route('siswa.infak.index'))->assertOk()->assertSee('Infak Pagi Berbagi Budi');

        // Export Excel
        $this->actingAs($data['admin'])
            ->get(route('admin.export.infak'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($data['psUser'])
            ->get(route('ps.export.infak'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
