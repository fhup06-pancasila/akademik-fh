<?php

namespace App\Http\Controllers;

use App\Services\AcademicAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KhsController extends Controller
{
    private const WEIGHTS = ['A' => 4, 'A-' => 3.67, 'B+' => 3.33, 'B' => 3, 'B-' => 2.67, 'C+' => 2.33, 'C' => 2, 'D' => 1, 'E' => 0];

    private const TYPES = ['R' => 'Reguler', 'S' => 'SP', 'A' => 'Antara', 'D' => 'Remedial', 'M' => 'MBKM', 'K' => 'Konversi'];

    public function __construct(private AcademicAccess $access) {}

    private function programs(Request $request): Collection
    {
        $user = $request->user();
        $programs = $this->access->programs();
        if (! $this->access->isKabag($user)) {
            $programs = $programs->only($this->access->assignedPrograms($user)->all());
        }
        abort_if($programs->isEmpty(), 403);
        $filters = $request->validate(['prodi' => 'nullable|string|max:2', 'q' => 'nullable|string|max:100',
            'periode' => 'nullable|digits:5', 'angkatan' => 'nullable|digits:4']);
        abort_if(isset($filters['prodi']) && ! $programs->has($filters['prodi']), 403);

        return $programs;
    }

    private function students(Request $request, Collection $programs): Builder
    {
        $ids = $programs->keys()->map(fn ($id) => (string) $id)->all();
        $query = DB::table('mahasiswa as m')->whereIn('m.prodi_id', $ids);
        if ($request->filled('prodi')) {
            $query->where('m.prodi_id', $request->input('prodi'));
        }

        return $query;
    }

    private function search(Builder $query, Request $request, array $columns): void
    {
        if ($request->filled('q')) {
            $query->where(function ($q) use ($columns, $request) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', '%'.$request->input('q').'%');
                }
            });
        }
    }

    public function index(Request $request): View
    {
        $programs = $this->programs($request);
        $query = $this->students($request, $programs);
        $years = (clone $query)->selectRaw('substr(m.tamasuk, 1, 4) as angkatan')->distinct()
            ->orderByDesc('angkatan')->pluck('angkatan')->filter(fn ($year) => preg_match('/^\d{4}$/', (string) $year));
        if ($request->filled('angkatan')) {
            $query->where('m.tamasuk', 'like', $request->input('angkatan').'%');
        }
        $this->search($query, $request, ['m.nim', 'm.nama_mhs']);
        $rows = $query->select('m.id', 'm.nim', 'm.nama_mhs', 'm.prodi_id', 'm.tamasuk', 'm.thnkurikulum')
            ->orderByDesc('m.tamasuk')->orderBy('m.nim')->orderBy('m.id')->paginate(20)->withQueryString();

        return view('khs.index', compact('programs', 'years', 'rows'));
    }

    private function student(Request $request, Collection $programs, int $id, bool $lock = false): object
    {
        $query = $this->students($request, $programs)->where('m.id', $id)
            ->select('m.id', 'm.nim', 'm.nama_mhs', 'm.prodi_id', 'm.thnkurikulum', 'm.tamasuk');
        $row = ($lock ? $query->lockForUpdate() : $query)->first() ?? abort(404);
        abort_if(blank($row->nim) || DB::table('mahasiswa')->where('nim', $row->nim)
            ->where('prodi_id', $row->prodi_id)->where('id', '<>', $id)->exists(), 409, 'Periksa NIM ganda atau kosong di Master Mahasiswa.');

        return $row;
    }

    private function grades(object $student): Builder
    {
        return DB::table('khs')->where('nim', $student->nim)->where('prodi_id', $student->prodi_id);
    }

    private function courses(object $student, Collection $programs): Builder
    {
        $code = $programs->get($student->prodi_id)->kode_dikti;
        $query = DB::table('mata_kuliah')->where('kdpst_dikti', $code);
        if (blank($code) || blank($student->thnkurikulum)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('kurikulum', $student->thnkurikulum);
    }

    private function terms(): Collection
    {
        return DB::table('tahunakademik')->orderByDesc('id')->get(['id', 'tahunakad', 'semester', 'is_active'])->keyBy('id');
    }

    public function show(Request $request, int $student): View
    {
        $programs = $this->programs($request);
        $student = $this->student($request, $programs, $student);
        $terms = $this->terms();
        $courses = $this->courses($student, $programs)->orderBy('nama_mk')->get(['idmk', 'kd_mk', 'nama_mk', 'sks']);
        $rows = $this->grades($student)->orderByDesc('thakad_id')->orderBy('kd_mk')->orderByDesc('id')->get();
        $edit = $request->filled('edit') ? ($rows->firstWhere('id', $request->integer('edit')) ?? abort(404)) : null;
        $periods = $rows->pluck('thakad_id')->unique();
        if ($request->filled('periode')) {
            $rows = $rows->where('thakad_id', $request->input('periode'));
        }
        $groups = $rows->groupBy('thakad_id')->map(function ($items) {
            $best = $items->where('aktif_khs', 1)->sortByDesc('nbobot')->unique('kd_mk');
            $sks = $best->sum(fn ($item) => (int) $item->sks);
            $points = $best->sum('mutumk');
            $incomplete = $best->contains(fn ($row) => blank($row->kd_mk)
                || ! isset(self::WEIGHTS[$row->n_huruf]) || ! is_numeric($row->nbobot)
                || (float) $row->nbobot !== (float) self::WEIGHTS[$row->n_huruf]
                || (int) $row->sks <= 0 || ! is_numeric($row->mutumk)
                || round((float) $row->nbobot * (int) $row->sks, 2) !== (float) $row->mutumk);
            $ips = $sks && ! $incomplete ? number_format($points / $sks, 2, ',', '.') : '—';

            return compact('items', 'best', 'sks', 'points', 'ips', 'incomplete');
        });
        $types = self::TYPES;
        $weights = self::WEIGHTS;

        return view('khs.show', compact('student', 'programs', 'courses', 'edit', 'periods', 'terms', 'groups', 'weights', 'types'));
    }

    public function save(Request $request, int $student, ?int $grade = null): RedirectResponse
    {
        return $this->change($request, $student, $grade, false);
    }

    public function toggle(Request $request, int $student, int $grade): RedirectResponse
    {
        return $this->change($request, $student, $grade, true);
    }

    private function change(Request $request, int $id, ?int $grade, bool $toggle): RedirectResponse
    {
        $programs = $this->programs($request);
        $term = DB::transaction(function () use ($request, $programs, $id, $grade, $toggle) {
            $student = $this->student($request, $programs, $id, true);
            $query = $this->grades($student);
            $old = $grade === null ? null : ((clone $query)->where('id', $grade)->lockForUpdate()->first() ?? abort(404));
            if ($old && $request->input('version') !== hash('sha256', json_encode($old))) {
                throw ValidationException::withMessages(['version' => 'Nilai telah berubah. Muat ulang KHS sebelum menyimpan.']);
            }
            if ($toggle) {
                $data = $request->validate(['aktif_khs' => 'required|boolean']);
            } else {
                $data = $request->validate([
                    'n_huruf' => ['required', Rule::in(array_keys(self::WEIGHTS))],
                    'status_nilai' => ['required', Rule::in(array_keys(self::TYPES))],
                ]);
                if (! $old) {
                    $data += $request->validate(['thakad_id' => 'required|digits:5|exists:tahunakademik,id']);
                    $request->validate(['idmk' => 'required|integer']);
                    $course = $this->courses($student, $programs)->where('idmk', $request->input('idmk'))->first();
                    if (! $course || blank($course->kd_mk) || mb_strlen($course->kd_mk) > 11 || mb_strlen($student->nim) > 11 || $course->sks < 1 || $course->sks > 99) {
                        throw ValidationException::withMessages(['idmk' => 'Periksa prodi, kurikulum, panjang NIM dan kode MK (maksimal 11 karakter), serta SKS.']);
                    }
                    $data += ['nim' => $student->nim, 'prodi_id' => $student->prodi_id, 'kd_mk' => $course->kd_mk,
                        'nama_mk' => $course->nama_mk, 'sks' => $course->sks, 'aktif_khs' => 1, 'created_at' => now()];
                }
                $data['nbobot'] = self::WEIGHTS[$data['n_huruf']];
                $data['mutumk'] = round($data['nbobot'] * (int) ($old->sks ?? $data['sks'] ?? 0), 2);
            }
            $data += ['user_updated' => (string) $request->user()->getKey(), 'updated_at' => now()];
            $merged = $data + (array) $old;
            if ($merged['aktif_khs'] && (! $old || ! $old->aktif_khs || $old->status_nilai !== $merged['status_nilai'])
                && (clone $query)->where('thakad_id', $merged['thakad_id'])->where('kd_mk', $merged['kd_mk'])
                    ->where('status_nilai', $merged['status_nilai'])->where('aktif_khs', 1)->when($old, fn ($q) => $q->where('id', '<>', $grade))->exists()) {
                throw ValidationException::withMessages(['idmk' => 'Nilai aktif untuk mata kuliah, periode dan jenis ini sudah ada.']);
            }
            if ($old) {
                $query->where('id', $grade)->update($data);
            } else {
                $grade = $query->insertGetId($data);
            }
            if (Schema::hasTable('khs_log')) {
                DB::table('khs_log')->insert(['khs_id' => $grade, 'aksi' => $toggle ? ($merged['aktif_khs'] ? 'Aktifkan' : 'Nonaktifkan') : ($old ? 'Edit' : 'Tambah'),
                    'sebelum' => $old?->n_huruf, 'sesudah' => $merged['n_huruf'], 'jenis_lama' => $old?->status_nilai, 'jenis_baru' => $merged['status_nilai'],
                    'petugas' => $data['user_updated'], 'created_at' => $data['updated_at']]);
            }

            return $merged['thakad_id'];
        }, 3);

        return redirect()->route('khs.show', ['student' => $id, 'periode' => $term])->with('status', 'KHS berhasil disimpan.');
    }

    private function report(Request $request, Collection $programs): Builder
    {
        return $this->students($request, $programs)->join('khs as k', function ($join) {
            $join->on('k.nim', '=', 'm.nim')->on('k.prodi_id', '=', 'm.prodi_id');
        })->whereNotExists(function ($q) {
            $q->selectRaw('1')->from('mahasiswa as other')->whereColumn('other.nim', 'm.nim')
                ->whereColumn('other.prodi_id', 'm.prodi_id')->whereColumn('other.id', '<>', 'm.id');
        });
    }

    public function log(Request $request): View
    {
        $programs = $this->programs($request);
        $terms = $this->terms();
        $history = Schema::hasTable('khs_log');
        $query = $this->report($request, $programs)->select('m.id', 'm.nama_mhs', 'm.nim', 'k.kd_mk', 'k.nama_mk', 'k.thakad_id');
        if ($request->filled('periode')) {
            $query->where('k.thakad_id', $request->input('periode'));
        }
        $this->search($query, $request, ['m.nim', 'm.nama_mhs', 'k.nama_mk', 'k.kd_mk']);
        if ($history) {
            $query->leftJoin('khs_log as l', 'l.khs_id', '=', 'k.id')
                ->addSelect('l.aksi', 'l.sebelum', 'l.jenis_lama', 'l.jenis_baru')
                ->selectRaw('coalesce(l.sesudah,k.n_huruf) as nilai, coalesce(l.petugas,k.user_updated) as petugas, coalesce(l.created_at,k.updated_at,k.created_at) as waktu')
                ->where(fn ($q) => $q->whereNotNull('l.id')->orWhereNotNull('k.user_updated'));
        } else {
            $query->whereNotNull('k.user_updated')->selectRaw('k.n_huruf as nilai, k.user_updated as petugas, coalesce(k.updated_at,k.created_at) as waktu');
        }
        $rows = $query->orderByDesc('waktu')->when($history, fn ($q) => $q->orderByDesc('l.id'))->orderByDesc('k.id')->paginate(25)->withQueryString();

        return view('khs.log', compact('rows', 'history', 'programs', 'terms'));
    }

    public function analysis(Request $request): View
    {
        $programs = $this->programs($request);
        $terms = $this->terms();
        $period = $request->input('periode') ?: ($terms->firstWhere('is_active', 1)->id ?? $terms->first()->id ?? null);
        $query = $this->report($request, $programs)->where('k.thakad_id', $period)->where('k.aktif_khs', 1)
            ->where('k.status_nilai', 'R')->whereNotIn('k.kd_mk', [...array_map('strval', range(10012001, 10012009)), 'HUK10100'])
            ->where(function ($valid) {
                foreach (self::WEIGHTS as $letter => $weight) {
                    $valid->orWhere(fn ($pair) => $pair->where('k.n_huruf', $letter)->where('k.nbobot', $weight));
                }
            })
            ->select('m.id', 'm.nim', 'm.nama_mhs', 'm.prodi_id', 'k.kd_mk')
            ->selectRaw('MAX(k.nama_mk) as nama_mk, MAX(k.nbobot) as bobot')
            ->groupBy('m.id', 'm.nim', 'm.nama_mhs', 'm.prodi_id', 'k.kd_mk');
        $summary = DB::query()->fromSub($query, 'best')->select('kd_mk')
            ->selectRaw('MAX(nama_mk) as nama_mk, COUNT(*) as total, SUM(CASE WHEN bobot > 1 THEN 1 ELSE 0 END) as lulus')
            ->groupBy('kd_mk')->get()->each(function ($item) {
                $item->rate = 100 * $item->lulus / $item->total;
            })->sortBy('rate');
        $atRisk = $summary->where('rate', '<', 70)->count();
        $keyword = mb_strtolower((string) $request->input('q'));
        $rows = $summary->filter(fn ($row) => str_contains(mb_strtolower($row->kd_mk.' '.$row->nama_mk),$keyword));
        $request->validate(['mk' => 'nullable|string|max:11']);
        $detail = $request->filled('mk') ? $query->where('k.kd_mk',$request->input('mk'))->orderBy('bobot')->orderBy('m.nim')->get() : null;

        return view('khs.analysis',compact('programs','terms','period','summary','rows','atRisk','detail'));
    }
}
