<?php

namespace Tests\Feature;

use App\Models\Rayon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class AdminRayonExportTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $name, string $email, ?int $rayonId = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => $role,
            'rayon_id' => $rayonId,
        ]);
    }

    /** @return array{workbook: string, sheets: array<int, string>} */
    private function readXlsxContents(string $filePath): array
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($filePath) === true);

        $workbook = (string) $zip->getFromName('xl/workbook.xml');
        $sheets = [];
        for ($i = 1; ; $i++) {
            $xml = $zip->getFromName("xl/worksheets/sheet{$i}.xml");
            if ($xml === false) {
                break;
            }
            $sheets[$i] = $xml;
        }
        $zip->close();

        return ['workbook' => $workbook, 'sheets' => $sheets];
    }

    public function test_admin_rayon_pages_display_export_buttons(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin', 'admin@example.com');
        $ps = $this->createUser(User::ROLE_PS, 'Pembimbing Satu', 'ps1@example.com');
        $rayon = Rayon::create(['nama_rayon' => 'Cicurug 1', 'ps_id' => $ps->id]);

        $this->actingAs($admin)
            ->get(route('admin.rayon.index'))
            ->assertOk()
            ->assertSee(route('admin.export.rayon'));

        $this->actingAs($admin)
            ->get(route('admin.rayon.show', $rayon))
            ->assertOk()
            ->assertSee(route('admin.export.rayon.show', $rayon));
    }

    public function test_admin_can_export_all_rayons_and_members_to_xlsx(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin', 'admin@example.com');
        $ps1 = $this->createUser(User::ROLE_PS, 'Pembimbing Satu', 'ps1@example.com');
        $ps2 = $this->createUser(User::ROLE_PS, 'Pembimbing Dua', 'ps2@example.com');
        $rayon1 = Rayon::create(['nama_rayon' => 'Cicurug 1', 'ps_id' => $ps1->id]);
        $rayon2 = Rayon::create(['nama_rayon' => 'Tajur 2', 'ps_id' => $ps2->id]);

        $this->createUser(User::ROLE_SISWA, 'Budi Santoso', 'budi@example.com', $rayon1->id);
        $this->createUser(User::ROLE_SISWA, 'Ani Wijaya', 'ani@example.com', $rayon2->id);

        $response = $this->actingAs($admin)->get(route('admin.export.rayon'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('data_rayon_dan_anggota.xlsx', (string) $response->headers->get('content-disposition'));

        $file = $response->getFile();
        $xlsx = $this->readXlsxContents($file->getPathname());

        $this->assertStringContainsString('Daftar Rayon', $xlsx['workbook']);
        $this->assertStringContainsString('Anggota Rayon', $xlsx['workbook']);

        $this->assertStringContainsString('Cicurug 1', $xlsx['sheets'][1]);
        $this->assertStringContainsString('Pembimbing Satu', $xlsx['sheets'][1]);
        $this->assertStringContainsString('Tajur 2', $xlsx['sheets'][1]);

        $this->assertStringContainsString('Budi Santoso', $xlsx['sheets'][2]);
        $this->assertStringContainsString('budi@example.com', $xlsx['sheets'][2]);
        $this->assertStringContainsString('Ani Wijaya', $xlsx['sheets'][2]);
        $this->assertStringContainsString('ani@example.com', $xlsx['sheets'][2]);
    }

    public function test_admin_can_export_rayon_detail_and_members_to_xlsx(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin', 'admin@example.com');
        $ps = $this->createUser(User::ROLE_PS, 'Pembimbing Satu', 'ps1@example.com');
        $ps2 = $this->createUser(User::ROLE_PS, 'Pembimbing Dua', 'ps2@example.com');
        $rayon1 = Rayon::create(['nama_rayon' => 'Cicurug 1', 'ps_id' => $ps->id]);
        $rayon2 = Rayon::create(['nama_rayon' => 'Tajur 2', 'ps_id' => $ps2->id]);

        $this->createUser(User::ROLE_SISWA, 'Budi Santoso', 'budi@example.com', $rayon1->id);
        $this->createUser(User::ROLE_SISWA, 'Siswa Rayon Lain', 'lain@example.com', $rayon2->id);

        $response = $this->actingAs($admin)->get(route('admin.export.rayon.show', $rayon1));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('anggota_rayon_cicurug_1.xlsx', (string) $response->headers->get('content-disposition'));

        $file = $response->getFile();
        $xlsx = $this->readXlsxContents($file->getPathname());

        $this->assertStringContainsString('Info Rayon', $xlsx['workbook']);
        $this->assertStringContainsString('Anggota Rayon', $xlsx['workbook']);

        $this->assertStringContainsString('Cicurug 1', $xlsx['sheets'][1]);
        $this->assertStringContainsString('Pembimbing Satu', $xlsx['sheets'][1]);
        $this->assertStringContainsString('ps1@example.com', $xlsx['sheets'][1]);

        $this->assertStringContainsString('Budi Santoso', $xlsx['sheets'][2]);
        $this->assertStringContainsString('budi@example.com', $xlsx['sheets'][2]);
        $this->assertStringNotContainsString('Siswa Rayon Lain', $xlsx['sheets'][2]);
    }

    public function test_non_admin_cannot_access_admin_rayon_exports(): void
    {
        $ps = $this->createUser(User::ROLE_PS, 'Pembimbing', 'ps@example.com');
        $rayon = Rayon::create(['nama_rayon' => 'Cicurug 1', 'ps_id' => $ps->id]);
        $siswa = $this->createUser(User::ROLE_SISWA, 'Siswa', 'siswa@example.com', $rayon->id);

        $this->actingAs($ps)->get(route('admin.export.rayon'))->assertForbidden();
        $this->actingAs($ps)->get(route('admin.export.rayon.show', $rayon))->assertForbidden();

        $this->actingAs($siswa)->get(route('admin.export.rayon'))->assertForbidden();
        $this->actingAs($siswa)->get(route('admin.export.rayon.show', $rayon))->assertForbidden();
    }
}
