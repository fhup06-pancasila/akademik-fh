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
        return DB::table('program_studi')->orderBy('id')->get()->map(function (object $program): object {
            $program->id = (string) $program->id;
            $program->name = trim(implode(' ', array_filter([
                $program->jenjang ?? $program->program_pendidikan ?? null,
                $program->nmprodi ?? null,
            ])));
            $class = trim((string) ($program->ketprogram ?? ''));
            $program->class_label = match (mb_strtoupper($class)) {
                '', 'R', 'REG', 'REGULER' => 'Reguler',
                'RK', 'REGULER KHUSUS' => 'Reguler Khusus',
                default => $class,
            };
            $program->label = $program->id.($program->name !== '' ? ' · '.$program->name : '').' — '.$program->class_label;

            return $program;
        })->keyBy('id');
    }

    public function coursePrograms(Collection $programs, Collection $allowed): array
    {
        $registered = $programs->filter(fn ($program) => filled($program->kode_dikti));
        $aliases = $registered->mapWithKeys(fn ($program) => [$program->id => (string) $program->kode_dikti])->all();
        $allowedCodes = $allowed->pluck('kode_dikti')->filter(fn ($code) => filled($code))->unique();

        $choices = $registered->groupBy('kode_dikti')->only($allowedCodes->all())->map(function (Collection $members, $code) {
            $program = clone $members->first();
            $program->legacy_id = $program->id;
            $program->id = (string) $code;
            $program->label = $program->id.($program->name !== '' ? ' · '.$program->name : '');

            return $program;
        })->sortKeys();

        return [$choices, $aliases];
    }

    public function transcriptPrograms(Collection $programs, Collection $allowed, array $aliases): array
    {
        $aliases = array_filter($aliases, fn ($target, $source) => $programs->has($source) && $programs->has($target), ARRAY_FILTER_USE_BOTH);
        $groupedPrograms = $programs->groupBy(fn ($program) => $aliases[$program->id] ?? $program->id);
        $allowedGroups = $allowed->map(fn ($program) => $aliases[$program->id] ?? $program->id)->unique();

        $choices = $groupedPrograms->only($allowedGroups->all())->map(function (Collection $members, $code) use ($programs) {
            $program = clone $programs->get($code);
            if ($members->count() > 1) {
                $classes = $members->map(fn ($member) => $member->class_label.' ('.$member->id.')');
                $program->label = $program->name.' — '.$classes->implode(' dan ');
            }

            return $program;
        })->sortKeys();

        return [$choices, $aliases];
    }
}
