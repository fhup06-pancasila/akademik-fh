<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicAccess
{
    public function ensureActive(User $user): void
    {
        abort_unless(
            $user->status_aktif === 'aktif' && $user->can_access_akademik
            && in_array($user->akademik_role, ['kabag', 'kasubag', 'staff'], true),
            403,
            'Akun Anda belum memiliki akses Akademik FH.'
        );
    }

    public function isKabag(User $user): bool
    {
        $this->ensureActive($user);

        return $user->akademik_role === 'kabag';
    }

    public function ensureAssignmentsReady(): void
    {
        abort_unless(
            DB::connection()->getSchemaBuilder()->hasTable('akademik_akses_prodi'),
            503,
            'Pengaturan akses prodi belum siap. Hubungi administrator Akademik FHUP.'
        );
    }

    public function assignedPrograms(User $user): Collection
    {
        $this->ensureAssignmentsReady();

        return DB::table('akademik_akses_prodi')->where('user_id', $user->getKey())->pluck('prodi_id');
    }

    public function programs(): Collection
    {
        $programs = DB::table('program_studi')->orderBy('id')->get()->keyBy('id');
        $observed = DB::table('mahasiswa')->select('prodi_id as code', 'kode_dikti as dikti')
            ->union(DB::table('mata_kuliah')->select('kd_prodi as code', 'kdpst_dikti as dikti'))
            ->get()->groupBy('code');

        foreach ($observed as $code => $records) {
            if (! preg_match('/^[A-Za-z0-9]{1,2}$/D', (string) $code)) {
                continue;
            }

            $program = $programs->get($code) ?? (object) [
                'id' => (string) $code, 'nmprodi' => null, 'jenjang' => null, 'kode_dikti' => null,
            ];
            $codes = $records->pluck('dikti')->filter()->unique()->values();
            if (! $program->kode_dikti && $codes->count() === 1) {
                $program->kode_dikti = $codes->first();
            }
            $programs->put($code, $program);
        }

        return $programs->sortKeys()->map(function (object $program): object {
            $program->label = match ((string) $program->id) {
                '30' => '30 · S1 Ilmu Hukum — Reguler',
                '31' => '31 · S1 Ilmu Hukum — Reguler Khusus',
                default => implode(' · ', array_filter([
                    (string) $program->id,
                    trim(($program->jenjang ?? '').' '.($program->nmprodi ?? '')),
                ], fn (string $part): bool => $part !== '')),
            };

            return $program;
        });
    }
}
