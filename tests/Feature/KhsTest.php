<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KhsTest extends TestCase
{
    private array $grade = ['thakad_id' => '20261', 'idmk' => 1, 'n_huruf' => 'A-', 'status_nilai' => 'R'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::unprepared("
            CREATE TABLE program_studi (id text, nmprodi text, jenjang text, kode_dikti text);
            INSERT INTO program_studi VALUES ('30','Hukum','S1','74201'),('31','Hukum','S1','74201');
            CREATE TABLE akademik_akses_prodi (user_id integer, prodi_id text);
            INSERT INTO akademik_akses_prodi VALUES (7,'31');
            CREATE TABLE mahasiswa (id integer, nim text, nama_mhs text, prodi_id text, tamasuk text, thnkurikulum text);
            INSERT INTO mahasiswa VALUES (1,'0001','Mahasiswa A','30','20251','2021'),(2,'0002','Mahasiswa B','31','20251','2021');
            CREATE TABLE tahunakademik (id text, tahunakad text, semester text, is_active integer);
            INSERT INTO tahunakademik VALUES ('20261','2026/2027','Gasal',1);
            CREATE TABLE mata_kuliah (idmk integer, kd_mk text, nama_mk text, sks integer, kdpst_dikti text, kurikulum text);
            INSERT INTO mata_kuliah VALUES (1,'H01','Perdata',3,'74201','2021'),(2,'H02','Luar',2,'74101','2021'),(3,'H03','Lama',3,'74201','2018');
            CREATE TABLE khs (id integer primary key, nim text, prodi_id text, kd_mk text, nama_mk text, thakad_id text, sks text,
                n_huruf text, nbobot numeric, mutumk numeric, status_nilai text, aktif_khs integer, user_updated text, created_at text, updated_at text);
        ");
        $this->actingAs((new User)->forceFill(['id' => 7, 'name' => 'Uji', 'email' => 'uji@example.test', 'akademik_role' => 'staff',
            'status_aktif' => 'aktif', 'can_access_akademik' => true]));
    }

    private function version(): string
    {
        return hash('sha256', json_encode(DB::table('khs')->where('id', 1)->first()));
    }

    public function test_student_scope_and_shared_catalog(): void
    {
        $this->get('/khs?angkatan=2025&q=0002')->assertOk()->assertSee('Mahasiswa B')->assertDontSee('Mahasiswa A');
        $this->get('/khs?prodi=30')->assertForbidden();
        $this->get('/khs/1')->assertNotFound();
        $this->post('/khs/1', $this->grade)->assertNotFound();
        $this->get('/khs/2')->assertOk()->assertSee('Perdata')->assertDontSee('H02')->assertDontSee('H03');
        foreach ([2, 3] as $id) {
            $this->post('/khs/2', ['idmk' => $id] + $this->grade)->assertSessionHasErrors('idmk');
        }
        $this->post('/khs/2', $this->grade + ['nbobot' => 0, 'mutumk' => 0, 'sks' => 1, 'nim' => '0001'])->assertRedirect();
        $this->assertDatabaseHas('khs', ['nim' => '0002', 'prodi_id' => '31', 'nbobot' => 3.67, 'mutumk' => 11.01, 'sks' => 3]);
        $this->post('/khs/2', $this->grade)->assertSessionHasErrors('idmk');
        $this->get('/khs/log')->assertOk()->assertSee('Perdata');
        DB::table('khs')->update(['prodi_id' => '30']);
        $this->get('/khs/2?edit=1')->assertNotFound();
        $this->put('/khs/2/1', $this->grade)->assertNotFound();
        $this->patch('/khs/2/1', ['aktif_khs' => 0])->assertNotFound();
        $this->get('/khs/log')->assertDontSee('Perdata');
        DB::table('mahasiswa')->insert(['id' => 3, 'nim' => '0002', 'prodi_id' => '31']);
        $this->post('/khs/2', $this->grade)->assertStatus(409);
    }

    public function test_edit_dialog_returns_to_the_selected_grade_on_validation_error(): void
    {
        $this->post('/khs/2', $this->grade)->assertRedirect();
        $url = '/khs/2?periode=20261';
        $this->get($url)->assertOk()->assertSee('data-grade-id="1"', false)
            ->assertSee('id="edit-grade"', false)->assertSee(route('khs.update', [2, 1]));
        $this->from($url)->put('/khs/2/1', [
            'edit_id' => '1', 'version' => $this->version(), 'n_huruf' => 'X', 'status_nilai' => 'R',
        ])->assertRedirect($url)->assertSessionHasErrors('n_huruf');
        $this->get($url)->assertOk()->assertSee('id="edit-errors"', false)
            ->assertDontSee('id="grade-form" class="collapse d-print-none show"', false);
        $this->assertDatabaseHas('khs', ['id' => 1, 'n_huruf' => 'A-']);
    }

    public function test_grade_history_totals_and_stale_edits(): void
    {
        (require database_path('migrations/2026_12_18_000005_create_khs_log_table.php'))->up();
        $this->post('/khs/2', $this->grade)->assertRedirect();
        $version = $this->version();
        $this->get('/khs/2?edit=1')->assertOk()->assertSee('IPS 3,67')->assertDontSee('(31)')->assertSee($version);
        $this->put('/khs/2/1', ['version' => $version, 'n_huruf' => 'D'] + $this->grade)->assertRedirect();
        $this->put('/khs/2/1', ['version' => $version] + $this->grade)->assertSessionHasErrors('version');
        $this->get('/khs/analisis?mk=H01')->assertOk()->assertSee('Mahasiswa B')->assertSee('0,0%');
        $this->post('/khs/2', ['status_nilai' => 'D', 'n_huruf' => 'A'] + $this->grade)->assertRedirect();
        $this->get('/khs/2')->assertOk()->assertSee('IPS 4,00')->assertSee('Tidak dihitung');
        $this->patch('/khs/2/1', ['version' => $this->version(), 'aktif_khs' => 0])->assertRedirect();
        $this->get('/khs/analisis')->assertOk()->assertDontSee('Perdata');
        $this->patch('/khs/2/1', ['version' => $this->version(), 'aktif_khs' => 1])->assertRedirect();
        $this->get('/khs/log')->assertOk()->assertSee('Nonaktifkan')->assertSee('Aktifkan')->assertSee('Edit');
        $this->assertDatabaseCount('khs_log', 5);
        $this->assertDatabaseHas('khs_log', ['sebelum' => 'A-', 'sesudah' => 'D', 'petugas' => '7']);
    }

    public function test_invalid_historical_grades_are_flagged_without_changing_data(): void
    {
        $this->post('/khs/2', $this->grade);
        DB::table('khs')->update(['nbobot' => 0, 'mutumk' => 0]);
        $this->get('/khs/2')->assertOk()->assertSee('IPS belum dapat dipastikan')->assertDontSee('IPS 0,00');
        $this->get('/khs/analisis')->assertOk()->assertDontSee('Perdata');
        $this->assertDatabaseHas('khs', ['n_huruf' => 'A-', 'nbobot' => 0]);
    }

    public function test_analysis_uses_best_regular_grade_and_respects_staff_scope(): void
    {
        $this->post('/khs/2', $this->grade);
        $row = (array) DB::table('khs')->first();
        unset($row['id']);
        DB::table('khs')->insert(['n_huruf' => 'E', 'nbobot' => 0] + $row);
        DB::table('khs')->insert(['kd_mk' => 'HUK10100', 'nama_mk' => 'Dikecualikan'] + $row);
        DB::table('khs')->insert(['prodi_id' => '30', 'nim' => '0001', 'n_huruf' => 'D', 'nbobot' => 1] + $row);
        $this->get('/khs/analisis?mk=H01')->assertOk()->assertSee('100,0%')->assertSee('<td>S1 Hukum — Reguler</td>', false)->assertDontSee('<td>31</td>', false)->assertDontSee('Dikecualikan')->assertDontSee('Mahasiswa A');
        auth()->user()->akademik_role = 'kabag';
        $this->get('/khs/analisis?mk=H01')->assertOk()->assertSee('50,0%')->assertSee('Mahasiswa A');
    }
}
