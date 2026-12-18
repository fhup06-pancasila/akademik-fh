<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AcademicMasterTest extends TestCase
{
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.hris' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);

        (require database_path('migrations/2026_12_16_000001_create_akademik_akses_prodi_table.php'))->up();
        Schema::connection('hris')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('status_aktif');
            $table->boolean('can_access_akademik');
            $table->string('akademik_role');
        });
        Schema::create('program_studi', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('nmprodi');
            $table->string('fakultas')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('program_pendidikan')->nullable();
            $table->string('ketprogram')->nullable();
            $table->string('kode_dikti')->nullable();
        });
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('nim');
            $table->string('nama_mhs');
            $table->string('prodi_id');
            $table->string('kode_dikti')->nullable();
            $table->string('tamasuk')->nullable();
            $table->string('thnkurikulum')->nullable();
            $table->unsignedTinyInteger('agama_id')->nullable();
            foreach (['jnskel', 'tmplahir', 'tgllahir', 'nisn', 'email', 'ktp', 'hp', 'jalur_pendaftaran',
                'jnspendaftaran', 'kelas_prodi', 'dosenpa', 'peminatan_id', 'nama_ayah', 'nama_ibu', 'alamat'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('peminatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_peminatan');
            $table->string('english_peminatan')->nullable();
            $table->string('nama_lain_peminatan')->nullable();
            $table->string('kurikulum', 5);
            $table->timestamps();
        });
        DB::table('peminatan')->insert(['nama_peminatan' => 'Peminatan arsip', 'nama_lain_peminatan' => 'Arsip', 'kurikulum' => '2025']);
        (require database_path('migrations/2026_12_18_000003_add_kode_dikti_to_peminatan.php'))->up();
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id('idmk');
            $table->string('kd_prodi');
            $table->string('kdpst_dikti')->nullable();
            $table->string('kd_mk');
            $table->string('nama_mk');
            $table->unsignedInteger('sks');
            $table->string('kurikulum');
            foreach (['englishmk', 'sks_prak', 'jenis_mk', 'kelompok_mk', 'smt', 'semester', 'sisipan_thnkurikulum',
                'aktif', 'praktikum', 'idkonsen', 'deskripsi', 'referensi'] as $column) {
                $table->string($column)->nullable();
            }
            $table->dateTime('tgl_insert')->nullable();
            $table->dateTime('tgl_update')->nullable();
        });
        Schema::create('jenis_mk', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('nmjenis_mk');
            $table->string('coursetypename')->nullable();
            $table->string('nourut')->nullable();
            $table->timestamps();
        });
        Schema::create('tahunakademik', function (Blueprint $table) {
            $table->string('id', 5)->primary();
            $table->string('tahunakad');
        });
        Schema::create('transkripatribut', function (Blueprint $table) {
            $table->id();
            $table->string('thakad', 5)->nullable();
            foreach (['noakre', 'tglsk', 'tglyudisium', 'skyudisium', 'status_skl', 'duedate_tglskl', 'nmdekan'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        DB::table('tahunakademik')->insert([
            ['id' => '20242', 'tahunakad' => '2024/2025'],
            ['id' => '20251', 'tahunakad' => '2025/2026'],
        ]);
        DB::table('transkripatribut')->insert(['thakad' => '20242', 'noakre' => 'Atribut arsip']);
        (require database_path('migrations/2026_12_16_000002_scope_transcript_attributes_by_program.php'))->up();

        DB::table('program_studi')->insert([
            ['id' => '30', 'nmprodi' => 'Ilmu Hukum', 'jenjang' => 'S1', 'ketprogram' => null, 'kode_dikti' => '74201'],
            ['id' => '31', 'nmprodi' => 'Ilmu Hukum', 'jenjang' => 'S1', 'ketprogram' => 'RK', 'kode_dikti' => '74201'],
        ]);
        DB::table('mahasiswa')->insert([
            ['nim' => '001', 'nama_mhs' => 'Mahasiswa Prodi A', 'prodi_id' => '30'],
            ['nim' => '002', 'nama_mhs' => 'Mahasiswa Prodi B', 'prodi_id' => '31'],
        ]);
    }

    public function test_reference_tables_preserve_existing_rows_and_support_forms_without_timestamps(): void
    {
        $migration = require database_path('migrations/2026_12_18_000004_create_academic_reference_tables.php');
        Schema::drop('jenis_mk');
        $migration->up();
        $this->actingAs($this->academicUser('kabag'));
        foreach ([
            'jenis-matakuliah' => ['A', ['id' => 'A', 'nmjenis_mk' => 'Wajib']],
            'predikat-kelulusan' => [1, ['nama_predikat' => 'Memuaskan', 'nama_predikat_eng' => 'Satisfactory']],
        ] as $master => [$id, $data]) {
            $url = '/master/'.$master;
            $this->get($url.'/tambah')->assertOk();
            $this->post($url, $data)->assertRedirect($url);
            $this->get($url)->assertOk();
            $this->get("$url/$id/edit")->assertOk();
            $this->put("$url/$id", $data)->assertRedirect($url);
            $migration->up();
            $this->assertDatabaseHas(config("academic-master.$master.table"), $data);
        }
        $this->get('/master/matakuliah/tambah')->assertOk()->assertSee('Wajib');
        $this->actingAs($this->academicUser('staff'));
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '30']);
        $this->get('/master/predikat-kelulusan')->assertOk();
        $this->put('/master/predikat-kelulusan/1', ['nama_predikat' => 'Ganti'])->assertForbidden();
    }

    public function test_agama_and_jenis_kelamin_are_student_lookups_only(): void
    {
        (require database_path('migrations/2026_12_18_000004_create_academic_reference_tables.php'))->up();
        DB::table('agama')->insert(['nmagama' => 'Agama contoh']);
        DB::table('jenis_kelamin')->insert(['id' => 'L', 'nmjk' => 'Label L']);
        $this->actingAs($this->academicUser('kabag'));
        $this->get('/master/mahasiswa/tambah')->assertOk()
            ->assertSee('Agama contoh')->assertSee('Label L')->assertSee('Perempuan')
            ->assertDontSee('/master/agama')->assertDontSee('/master/jenis-kelamin');

        foreach (['agama', 'jenis-kelamin'] as $master) {
            $this->get("/master/$master")->assertNotFound();
            $this->post("/master/$master")->assertNotFound();
            $this->put("/master/$master/1")->assertNotFound();
        }
    }

    public function test_lecturer_access_matches_registered_dikti_and_legacy_names(): void
    {
        (require database_path('migrations/2026_12_18_000004_create_academic_reference_tables.php'))->up();
        $data = [
            'nama' => 'Dosen contoh', 'nidn' => '0001', 'pendidikan_magister' => 'MH',
            'pendidikan_doktor' => 'Dr', 'status_dosen' => 'Aktif', 'kesesuaian_kompetensi_inti_ps' => 'YA',
            'jabatan_akademik' => 'LEKTOR', 'sertifikasi_profesional' => 'A', 'sertifikasi_kompetensi' => 'B',
            'matakuliah_diampu' => 'Hukum', 'pendidikan_tertinggi' => 'S3', 'matakuliah_diampu_ps_lain' => '-',
            'kesesuaian_bidang_keahlian' => 'YA', 'status' => 'TETAP', 'sertifikasi' => 'YA', 'doc' => 'cv.pdf',
        ];
        DB::table('dosen')->insert(['prodi' => 'Ilmu Hukum (S1)'] + $data);
        DB::table('dosen')->insert(['prodi' => 'Hukum ( S3 )', 'nama' => 'Dosen luar'] + $data);
        $this->actingAs($this->academicUser('staff'));
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '31']);
        $this->get('/master/dosen?prodi=30')->assertOk()->assertSee('Dosen contoh')->assertDontSee('Dosen luar');
        $this->get('/master/dosen/1/edit')->assertOk()->assertSee('value="S1 Ilmu Hukum"', false);
        $this->get('/master/dosen/2/edit')->assertNotFound();
        $this->put('/master/dosen/2', $data)->assertNotFound();
        $this->post('/master/dosen', ['prodi' => '74201'] + $data)->assertSessionHasErrors('nidn');
        $this->post('/master/dosen', ['prodi' => '32'] + $data)->assertSessionHasErrors('prodi');
        $this->post('/master/dosen', ['prodi' => '31', 'status' => 'LAIN'] + $data)->assertSessionHasErrors('status');
        $this->post('/master/dosen', ['prodi' => '31', 'nidn' => '0002'] + $data)->assertRedirect('/master/dosen');
        $this->assertDatabaseHas('dosen', ['nidn' => '0002', 'prodi' => '74201']);
        $this->put('/master/dosen/1', ['nama' => 'Dosen revisi'] + $data)->assertRedirect('/master/dosen');
        $this->assertDatabaseHas('dosen', ['nama' => 'Dosen revisi', 'prodi' => 'Ilmu Hukum (S1)']);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $path) {
            unlink($path);
        }

        parent::tearDown();
    }

    public function test_staff_scope_applies_to_list_direct_updates_and_imports(): void
    {
        $this->actingAs($this->academicUser('staff'));
        $this->get('/master/mahasiswa')->assertForbidden();
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '30']);

        $this->get('/master/mahasiswa')->assertOk()->assertSee('Mahasiswa Prodi A')->assertDontSee('Mahasiswa Prodi B');
        $this->get('/master/mahasiswa?prodi=31')->assertForbidden();
        $this->get('/master/mahasiswa/2/edit')->assertNotFound();
        $this->put('/master/mahasiswa/2', ['nim' => '002', 'nama_mhs' => 'Diubah'])->assertNotFound();
        $this->post('/master/mahasiswa', ['prodi' => '31', 'nim' => '003', 'nama_mhs' => 'Di luar prodi'])
            ->assertSessionHasErrors('prodi');
        $this->post('/master/mahasiswa/impor', [
            'prodi' => '31', 'excel' => $this->excel([['nim', 'nama_mhs'], ['003', 'Di luar prodi']]),
        ])->assertSessionHasErrors('prodi');
        $this->post('/master/jenis-matakuliah', ['id' => 'C', 'nmjenis_mk' => 'Peminatan'])->assertForbidden();
        $this->get('/akses-prodi')->assertForbidden();
        $this->assertDatabaseCount('mahasiswa', 2);
    }

    public function test_kabag_sees_all_programs_and_can_write_shared_references(): void
    {
        $this->actingAs($this->academicUser('kabag'));
        $this->get('/master/mahasiswa')->assertOk()->assertSee('Mahasiswa Prodi A')->assertSee('Mahasiswa Prodi B');
        $this->post('/master/jenis-matakuliah', ['id' => 'A', 'nmjenis_mk' => 'Wajib'])->assertRedirect('/master/jenis-matakuliah');
        $this->assertDatabaseHas('jenis_mk', ['id' => 'A', 'nmjenis_mk' => 'Wajib']);
    }

    public function test_kabag_can_assign_and_revoke_an_active_staff_members_programs(): void
    {
        DB::connection('hris')->table('users')->insert([
            'id' => 2, 'name' => 'Staff Prodi', 'email' => 'staff@example.test',
            'status_aktif' => 'aktif', 'can_access_akademik' => true, 'akademik_role' => 'staff',
        ]);
        $this->actingAs($this->academicUser('kabag'));
        $this->get('/akses-prodi')->assertOk()->assertSee('Staff Prodi')
            ->assertSee('S1 Ilmu Hukum — Reguler')->assertDontSee('30 · S1')
            ->assertSee('S1 Ilmu Hukum — Reguler Khusus')->assertDontSee('31 · S1');
        DB::table('mahasiswa')->insert(['nim' => '0099', 'nama_mhs' => 'Data lama', 'prodi_id' => '99']);
        $this->get('/akses-prodi')->assertOk()->assertDontSee('value="99"', false);
        $this->put('/akses-prodi/2', ['prodi' => ['99']])->assertSessionHasErrors('prodi.0');
        $this->put('/akses-prodi/2', ['prodi' => ['30', '31']])->assertRedirect();
        $this->assertDatabaseHas('akademik_akses_prodi', ['user_id' => 2, 'prodi_id' => '31']);
        $this->put('/akses-prodi/2', ['prodi' => ['30']])->assertRedirect();
        $this->assertDatabaseMissing('akademik_akses_prodi', ['user_id' => 2, 'prodi_id' => '31']);
    }

    public function test_workbooks_insert_atomically_and_keep_older_curricula(): void
    {
        $this->actingAs($this->academicUser('kabag'));
        $download = $this->get('/master/mahasiswa/template')->assertOk()->assertDownload('template-mahasiswa.xlsx');
        $this->files[] = $download->baseResponse->getFile()->getPathname();
        $this->post('/master/mahasiswa/impor', [
            'prodi' => '30', 'excel' => $this->excel([['nim', 'nama_mhs'], ['0003', 'Data baru'], ['001', 'Duplikat']]),
        ])->assertSessionHasErrors('excel');
        $this->assertDatabaseMissing('mahasiswa', ['nim' => '0003']);
        $this->post('/master/mahasiswa/impor', [
            'prodi' => '30', 'excel' => $this->excel([['nim', 'nama_mhs'], ['0003', 'Data baru']]),
        ])->assertRedirect('/master/mahasiswa')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa', ['nim' => '0003', 'prodi_id' => '30']);

        DB::table('mata_kuliah')->insert(['kd_prodi' => '30', 'kurikulum' => '2022', 'kd_mk' => 'H101', 'nama_mk' => 'Kurikulum lama', 'sks' => 2]);
        $this->post('/master/matakuliah/impor', [
            'prodi' => '30', 'kurikulum' => '2026', 'excel' => $this->excel([['kd_mk', 'nama_mk', 'sks'], ['H101', 'Kurikulum baru', 3]]),
        ])->assertRedirect('/master/matakuliah')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mata_kuliah', ['kd_mk' => 'H101', 'kurikulum' => '2022', 'sks' => 2]);
        $this->assertDatabaseHas('mata_kuliah', ['kd_mk' => 'H101', 'kurikulum' => '2026', 'sks' => 3]);
    }

    public function test_missing_assignments_table_returns_service_unavailable_and_denies_access(): void
    {
        Schema::drop('akademik_akses_prodi');

        $this->actingAs($this->academicUser('kabag'));
        $this->get('/akses-prodi')->assertServiceUnavailable();
        $this->put('/akses-prodi/2', ['prodi' => ['30']])->assertServiceUnavailable();

        $this->actingAs($this->academicUser('staff'));
        $this->get('/master/mahasiswa')->assertServiceUnavailable();
    }

    public function test_student_forms_work_without_the_optional_religion_reference(): void
    {
        DB::table('mahasiswa')->where('id', 1)->update(['agama_id' => 2]);
        $this->actingAs($this->academicUser('kabag'));

        $this->get('/master/mahasiswa/tambah')->assertOk()
            ->assertSee('S1 Ilmu Hukum — Reguler')->assertDontSee('30 · S1')
            ->assertSee('S1 Ilmu Hukum — Reguler Khusus')->assertDontSee('31 · S1')
            ->assertDontSee('name="agama_id"', false);
        $this->get('/master/mahasiswa/1/edit')->assertOk();
        $this->put('/master/mahasiswa/1', ['nim' => '001', 'nama_mhs' => 'Nama diperbarui'])
            ->assertRedirect('/master/mahasiswa');
        $this->assertDatabaseHas('mahasiswa', ['id' => 1, 'nama_mhs' => 'Nama diperbarui', 'agama_id' => 2]);
    }

    public function test_law_classes_share_one_transcript_attribute_per_period(): void
    {
        $this->actingAs($this->academicUser('kabag'));
        $path = '/master/atribut-transkrip';
        $this->get($path)->assertOk()->assertSee('Belum dipetakan')->assertDontSee('Impor Excel');
        $this->get($path.'/1/edit')->assertOk()->assertSee('name="prodi"', false);

        $this->put($path.'/1', ['prodi' => '31', 'thakad' => '20242', 'noakre' => 'Atribut arsip'])
            ->assertRedirect($path);
        $this->assertDatabaseHas('transkripatribut', ['thakad' => '20242', 'prodi_id' => '30', 'noakre' => 'Atribut arsip']);

        $this->post($path, ['prodi' => '30', 'thakad' => '20251', 'noakre' => 'SK Ilmu Hukum'])->assertRedirect($path);
        $this->post($path, ['prodi' => '31', 'thakad' => '20251', 'noakre' => 'Data duplikat'])->assertSessionHasErrors('thakad');
        $this->get($path.'?prodi=30')->assertOk()->assertSee('SK Ilmu Hukum');
        $this->get($path.'?prodi=31')->assertOk()->assertSee('SK Ilmu Hukum');
        $this->get($path.'/template')->assertNotFound();
        $this->assertDatabaseCount('transkripatribut', 2);
    }

    public function test_reguler_khusus_staff_can_edit_shared_transcript_attributes_only(): void
    {
        DB::table('program_studi')->insert(['id' => '32', 'nmprodi' => 'Prodi Lain', 'jenjang' => 'S2', 'kode_dikti' => null]);
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '31']);
        DB::table('transkripatribut')->insert([
            ['prodi_id' => '30', 'thakad' => '20251', 'noakre' => 'SK Ilmu Hukum'],
            ['prodi_id' => '32', 'thakad' => '20251', 'noakre' => 'SK Prodi Lain'],
        ]);
        $this->actingAs($this->academicUser('staff'));
        $path = '/master/atribut-transkrip';

        $this->get($path)->assertOk()->assertSee('SK Ilmu Hukum')->assertDontSee('SK Prodi Lain')->assertDontSee('Atribut arsip');
        $this->get($path.'?prodi=32')->assertForbidden();
        $this->get($path.'/3/edit')->assertNotFound();
        $this->post($path, ['prodi' => '32', 'thakad' => '20242'])->assertSessionHasErrors('prodi');
        $this->put($path.'/2', ['prodi' => '32', 'thakad' => '20251', 'noakre' => 'SK terbaru'])->assertRedirect($path);
        $this->assertDatabaseHas('transkripatribut', ['id' => 2, 'prodi_id' => '30', 'noakre' => 'SK terbaru']);

        $this->get('/master/mahasiswa')->assertOk()->assertSee('Mahasiswa Prodi B')->assertDontSee('Mahasiswa Prodi A');
    }

    public function test_program_studi_is_the_only_program_reference(): void
    {
        DB::table('mahasiswa')->insert(['nim' => '0099', 'nama_mhs' => 'Mahasiswa Lama', 'prodi_id' => '99', 'kode_dikti' => 'LAMA']);
        DB::table('mata_kuliah')->insert(['kd_prodi' => '98', 'kdpst_dikti' => 'LAMA', 'kurikulum' => '2025', 'kd_mk' => 'L01', 'nama_mk' => 'MK Lama', 'sks' => 2]);
        DB::table('program_studi')->insert(['id' => '40', 'nmprodi' => 'Prodi Referensi', 'program_pendidikan' => 'Magister', 'ketprogram' => 'Eksekutif', 'kode_dikti' => null]);
        DB::table('mahasiswa')->where('id', 1)->update(['kode_dikti' => 'LAMA']);
        $this->actingAs($this->academicUser('kabag'));

        $this->get('/master/mahasiswa')->assertOk()->assertSee('Prodi tidak terdaftar')->assertDontSee('99 · Prodi');
        $this->get('/master/mahasiswa?prodi=99')->assertForbidden();
        $this->get('/master/mahasiswa/tambah')->assertOk()
            ->assertSee('Magister Prodi Referensi — Eksekutif')
            ->assertDontSee('value="99"', false)->assertDontSee('value="98"', false);
        $this->post('/master/mahasiswa', ['prodi' => '99', 'nim' => '0100', 'nama_mhs' => 'Tidak sah'])->assertSessionHasErrors('prodi');
        $this->post('/master/matakuliah/impor', [
            'prodi' => '98', 'kurikulum' => '2026', 'excel' => $this->excel([['kd_mk', 'nama_mk', 'sks'], ['L02', 'MK baru', 2]]),
        ])->assertSessionHasErrors('prodi');

        $this->put('/master/mahasiswa/1', ['nim' => '001', 'nama_mhs' => 'Nama baru'])->assertRedirect('/master/mahasiswa');
        $this->assertDatabaseHas('mahasiswa', ['id' => 1, 'kode_dikti' => '74201']);
        $this->post('/master/mahasiswa', ['prodi' => '40', 'nim' => '0040', 'nama_mhs' => 'Mahasiswa baru'])->assertRedirect('/master/mahasiswa');
        $this->assertDatabaseHas('mahasiswa', ['nim' => '0040', 'prodi_id' => '40', 'kode_dikti' => null]);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => '0100']);

        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '99']);
        $this->actingAs($this->academicUser('staff'));
        $this->get('/master/mahasiswa')->assertForbidden();
    }

    public function test_transcript_group_labels_follow_registered_programs(): void
    {
        DB::table('program_studi')->whereIn('id', ['30', '31'])->update(['nmprodi' => 'Ilmu Hukum Baru']);
        $this->actingAs($this->academicUser('kabag'));

        $this->get('/master/atribut-transkrip/tambah')->assertOk()
            ->assertSee('S1 Ilmu Hukum Baru — Reguler dan Reguler Khusus');
        DB::table('program_studi')->where('id', '31')->delete();
        $this->get('/master/atribut-transkrip?prodi=31')->assertForbidden();
        $this->post('/master/atribut-transkrip', ['prodi' => '31', 'thakad' => '20251'])->assertSessionHasErrors('prodi');
    }

    public function test_course_catalog_is_shared_by_dikti_regardless_of_class_code(): void
    {
        DB::table('program_studi')->insert(['id' => '32', 'nmprodi' => 'Magister Hukum', 'jenjang' => 'S2', 'kode_dikti' => '74101']);
        DB::table('mata_kuliah')->insert([
            ['kd_prodi' => '30', 'kdpst_dikti' => '74201', 'kurikulum' => '2025', 'kd_mk' => 'H01', 'nama_mk' => 'Hukum Pidana', 'sks' => 2],
            ['kd_prodi' => '31', 'kdpst_dikti' => '74201', 'kurikulum' => '2025', 'kd_mk' => 'H02', 'nama_mk' => 'Hukum Perdata', 'sks' => 3],
            ['kd_prodi' => '', 'kdpst_dikti' => '74201', 'kurikulum' => '2025', 'kd_mk' => 'H03', 'nama_mk' => 'Hukum Adat', 'sks' => 3],
            ['kd_prodi' => '31', 'kdpst_dikti' => '74101', 'kurikulum' => '2025', 'kd_mk' => 'M01', 'nama_mk' => 'Mata Kuliah Prodi Lain', 'sks' => 3],
            ['kd_prodi' => '30', 'kdpst_dikti' => null, 'kurikulum' => '2025', 'kd_mk' => 'X01', 'nama_mk' => 'Mata Kuliah Tanpa Dikti', 'sks' => 3],
        ]);
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '31']);
        $this->actingAs($this->academicUser('staff'));
        $path = '/master/matakuliah';

        $form = $this->get($path.'/tambah')->assertOk()->assertSee('S1 Ilmu Hukum')->assertDontSee('74201 ·')->assertDontSee('Reguler Khusus');
        $this->assertSame(1, substr_count($form->getContent(), 'value="74201"'));
        foreach (['30', '31', '74201'] as $code) {
            $this->get($path.'?prodi='.$code)->assertOk()
                ->assertSee('Hukum Pidana')->assertSee('Hukum Perdata')->assertSee('Hukum Adat')
                ->assertDontSee('Mata Kuliah Prodi Lain')->assertDontSee('Mata Kuliah Tanpa Dikti');
        }
        $this->get($path.'?prodi=74101')->assertForbidden();
        $this->get($path.'/4/edit')->assertNotFound();
        $this->get($path.'/5/edit')->assertNotFound();
        $this->get($path.'/1/edit')->assertOk()->assertSee('S1 Ilmu Hukum')->assertDontSee('74201 ·');
        $this->put($path.'/1', ['kd_mk' => 'H01', 'nama_mk' => 'Hukum Pidana Baru', 'sks' => 2, 'kurikulum' => '2025', 'prodi' => '32'])
            ->assertRedirect($path)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mata_kuliah', ['idmk' => 1, 'kdpst_dikti' => '74201', 'nama_mk' => 'Hukum Pidana Baru']);

        DB::table('akademik_akses_prodi')->where('user_id', 1)->update(['prodi_id' => '30']);
        $this->get($path)->assertOk()->assertSee('Hukum Pidana Baru')->assertSee('Hukum Perdata')->assertSee('Hukum Adat');
        $this->get('/master/mahasiswa')->assertOk()->assertSee('Mahasiswa Prodi A')->assertDontSee('Mahasiswa Prodi B');
    }

    public function test_course_create_and_import_use_dikti_curriculum_and_course_identity(): void
    {
        $this->actingAs($this->academicUser('kabag'));
        $path = '/master/matakuliah';
        $course = ['kd_mk' => 'H04', 'nama_mk' => 'Hukum Perjanjian', 'sks' => 2, 'kurikulum' => '2026'];

        $this->post($path, $course + ['prodi' => '31'])->assertRedirect($path)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mata_kuliah', ['kd_mk' => 'H04', 'kdpst_dikti' => '74201', 'kd_prodi' => '30', 'kurikulum' => '2026']);
        $this->post($path, $course + ['prodi' => '30'])->assertSessionHasErrors('kd_mk');
        $this->post($path.'/impor', [
            'prodi' => '74201', 'kurikulum' => '2026', 'excel' => $this->excel([['kd_mk', 'nama_mk', 'sks'], ['H04', 'Duplikat', 2]]),
        ])->assertSessionHasErrors('excel');
        $this->post($path.'/impor', [
            'prodi' => '74201', 'kurikulum' => '2027', 'excel' => $this->excel([['kd_mk', 'nama_mk', 'sks'], ['H04', 'Kurikulum baru', 3]]),
        ])->assertRedirect($path)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mata_kuliah', ['kd_mk' => 'H04', 'kdpst_dikti' => '74201', 'kurikulum' => '2027']);
        $this->assertDatabaseCount('mata_kuliah', 2);
    }

    public function test_peminatan_is_shared_by_dikti_and_distinct_by_curriculum(): void
    {
        DB::table('program_studi')->insert(['id' => '32', 'nmprodi' => 'Magister Hukum', 'jenjang' => 'S2', 'kode_dikti' => '74101']);
        $this->actingAs($this->academicUser('kabag'));
        $path = '/master/peminatan';

        $this->get($path)->assertOk()->assertSee('Belum dipetakan')->assertDontSee('Impor Excel');
        $this->put($path.'/1', ['nama_peminatan' => 'Peminatan arsip', 'kurikulum' => '2025', 'prodi' => '31'])->assertRedirect($path);
        $this->assertDatabaseHas('peminatan', ['id' => 1, 'kode_dikti' => '74201', 'nama_lain_peminatan' => 'Arsip']);

        $entry = ['nama_peminatan' => 'Hukum Pidana', 'english_peminatan' => 'Criminal Law', 'kurikulum' => '2026'];
        $this->post($path, $entry + ['prodi' => '30'])->assertRedirect($path)->assertSessionHasNoErrors();
        $this->post($path, $entry + ['prodi' => '31'])->assertSessionHasErrors('nama_peminatan');
        $this->post($path, $entry + ['prodi' => '74101'])->assertRedirect($path);
        $this->get($path.'?prodi=74201')->assertOk()->assertSee('Peminatan arsip');

        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '31']);
        $this->actingAs($this->academicUser('staff'));
        $this->get($path)->assertOk()->assertSee('S1 Ilmu Hukum')->assertDontSee('74201 ·')->assertDontSee('Magister Hukum');
        $this->get($path.'?prodi=74101')->assertForbidden();
        $this->get($path.'/3/edit')->assertNotFound();
        $this->put($path.'/2', ['nama_peminatan' => 'Pidana baru', 'kurikulum' => '2026', 'prodi' => '74101'])->assertRedirect($path);
        $this->assertDatabaseHas('peminatan', ['id' => 2, 'kode_dikti' => '74201', 'nama_peminatan' => 'Pidana baru']);
    }

    public function test_student_and_course_concentrations_use_their_dikti_and_curriculum(): void
    {
        DB::table('program_studi')->insert(['id' => '32', 'nmprodi' => 'Magister Hukum', 'jenjang' => 'S2', 'kode_dikti' => '74101']);
        DB::table('peminatan')->insert([
            ['kode_dikti' => '74201', 'kurikulum' => '2026', 'nama_peminatan' => 'Peminatan S1'],
            ['kode_dikti' => '74101', 'kurikulum' => '2026', 'nama_peminatan' => 'Peminatan S2'],
            ['kode_dikti' => '74201', 'kurikulum' => '2025', 'nama_peminatan' => 'Peminatan tahun lama'],
        ]);
        DB::table('akademik_akses_prodi')->insert(['user_id' => 1, 'prodi_id' => '31']);
        $this->actingAs($this->academicUser('staff'));

        $this->get('/master/mahasiswa/tambah')->assertOk()
            ->assertSee('Peminatan S1 (S1 Ilmu Hukum · 2026)')->assertDontSee('Peminatan S2')->assertDontSee('Peminatan arsip');
        $this->get('/master/matakuliah/tambah')->assertOk()->assertSee('Peminatan S1 (S1 Ilmu Hukum · 2026)')->assertDontSee('Peminatan S2');

        $student = ['prodi' => '31', 'nim' => '011', 'nama_mhs' => 'Mahasiswa baru', 'thnkurikulum' => '2026'];
        $this->post('/master/mahasiswa', $student + ['peminatan_id' => 3])->assertSessionHasErrors('peminatan_id');
        $this->post('/master/mahasiswa', $student + ['peminatan_id' => 4])->assertSessionHasErrors('peminatan_id');
        $this->post('/master/mahasiswa', $student + ['peminatan_id' => 2])->assertRedirect('/master/mahasiswa')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa', ['nim' => '011', 'peminatan_id' => 2, 'kode_dikti' => '74201']);

        $course = ['prodi' => '74201', 'kd_mk' => 'H05', 'nama_mk' => 'Mata Kuliah Peminatan', 'sks' => 2, 'kurikulum' => '2026'];
        $this->post('/master/matakuliah', $course + ['idkonsen' => 3])->assertSessionHasErrors('idkonsen');
        $this->post('/master/matakuliah', $course + ['idkonsen' => 2])->assertRedirect('/master/matakuliah')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mata_kuliah', ['kd_mk' => 'H05', 'idkonsen' => 2]);

        $this->post('/master/matakuliah/impor', ['prodi' => '74201', 'kurikulum' => '2026', 'excel' => $this->excel([
            ['kd_mk', 'nama_mk', 'sks', 'idkonsen'], ['H06', 'Diizinkan', 2, 2], ['H07', 'Ditolak', 2, 3],
        ])])->assertSessionHasErrors('excel');
        $this->assertDatabaseMissing('mata_kuliah', ['kd_mk' => 'H06']);

        DB::table('mahasiswa')->where('id', 2)->update(['peminatan_id' => 1]);
        $this->get('/master/mahasiswa/2/edit')->assertOk()->assertSee('Peminatan lama (ID 1)');
        $this->put('/master/mahasiswa/2', ['nim' => '002', 'nama_mhs' => 'Data lama diperbarui', 'peminatan_id' => 1])
            ->assertRedirect('/master/mahasiswa')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa', ['id' => 2, 'peminatan_id' => 1]);
    }

    public function test_missing_peminatan_migration_does_not_break_student_or_course_forms(): void
    {
        (require database_path('migrations/2026_12_18_000003_add_kode_dikti_to_peminatan.php'))->down();
        $this->actingAs($this->academicUser('kabag'));
        $this->get('/master/peminatan')->assertServiceUnavailable();
        $this->get('/master/mahasiswa/tambah')->assertOk()->assertDontSee('name="peminatan_id"', false);
        $this->get('/master/matakuliah/tambah')->assertOk()->assertDontSee('name="idkonsen"', false);
    }

    private function academicUser(string $role): User
    {
        return (new User)->forceFill([
            'id' => 1,
            'name' => 'Akun Uji',
            'email' => 'uji@example.test',
            'status_aktif' => 'aktif',
            'can_access_akademik' => true,
            'akademik_role' => $role,
        ]);
    }

    private function excel(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'master-test-');
        $this->files[] = $path;
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $cells) {
            $writer->addRow(Row::fromValues($cells));
        }
        $writer->close();

        return new UploadedFile($path, 'master.xlsx', null, null, true);
    }
}
