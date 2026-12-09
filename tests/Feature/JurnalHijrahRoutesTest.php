<?php

namespace Tests\Feature;

use Tests\TestCase;

class JurnalHijrahRoutesTest extends TestCase
{
    public function test_jurnal_hijrah_and_proof_routes_return_not_found(): void
    {
        $this->get('/ps/jurnal-hijrah')->assertNotFound();
        $this->get('/ps/jurnal-hijrah/buat')->assertNotFound();
        $this->post('/ps/jurnal-hijrah')->assertNotFound();
        $this->get('/ps/jurnal-hijrah/1')->assertNotFound();
        $this->patch('/ps/jurnal-hijrah/1/selesai')->assertNotFound();
        $this->patch('/ps/jurnal-hijrah/laporan/1')->assertNotFound();
        $this->get('/siswa/jurnal-hijrah')->assertNotFound();
        $this->get('/siswa/jurnal-hijrah/1')->assertNotFound();
        $this->post('/siswa/jurnal-hijrah/tugas/1/laporan')->assertNotFound();
        $this->get('/bukti/jurnal/1')->assertNotFound();
    }
}
