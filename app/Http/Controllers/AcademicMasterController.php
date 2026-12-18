<?php

namespace App\Http\Controllers;

use App\Services\AcademicAccess;
use App\Services\MasterWorkbook;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AcademicMasterController extends Controller
{
    public function __construct(private AcademicAccess $access, private MasterWorkbook $workbook) {}

    public function index(Request $request, string $master): View
    {
        [$definition, $programs, $kabag] = $this->context($request, $master);
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'prodi' => 'nullable|string|max:'.($definition['prodi_length'] ?? 2),
        ]);
        $query = $this->query($definition, $programs, $kabag)
            ->select(array_unique([$definition['key'], ...$definition['columns']]));

        if (($filters['q'] ?? '') !== '') {
            $search = $filters['q'];
            $query->where(function (Builder $query) use ($definition, $search) {
                foreach ($definition['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }
        if (isset($definition['prodi'], $filters['prodi'])) {
            $filters['prodi'] = $definition['program_aliases'][$filters['prodi']] ?? $filters['prodi'];
            abort_unless($programs->has($filters['prodi']), 403);
            $query->where($definition['prodi'], $filters['prodi']);
        }

        $records = $query->orderByDesc($definition['key'])->paginate(25)->withQueryString();
        $canWrite = $kabag || isset($definition['prodi']);

        return view('master.index', compact('master', 'definition', 'programs', 'records', 'filters', 'canWrite'));
    }

    public function create(Request $request, string $master): View
    {
        [$definition, $programs, $kabag] = $this->context($request, $master, true);

        return $this->form($master, $definition, $programs);
    }

    public function edit(Request $request, string $master, string $record): View
    {
        [$definition, $programs, $kabag] = $this->context($request, $master, true);
        $row = $this->record($definition, $programs, $kabag, $record);

        $changeProgram = $kabag && ($definition['editable_prodi'] ?? false);

        return $this->form($master, $definition, $programs, $row, $changeProgram);
    }

    public function store(Request $request, string $master): RedirectResponse
    {
        [$definition, $programs] = $this->context($request, $master, true);
        $data = $request->validate($this->rules($definition));

        if (isset($definition['prodi'])) {
            $data += $this->programData($definition, $programs, $request->input('prodi'));
        }

        DB::transaction(fn () => $this->insert($definition, $data), 3);

        return $this->listing($master, 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, string $master, string $record): RedirectResponse
    {
        [$definition, $programs, $kabag] = $this->context($request, $master, true);
        $data = $request->validate($this->rules($definition, true));

        $program = $request->input('prodi');
        DB::transaction(function () use ($definition, $programs, $kabag, $record, $data, $program) {
            $row = $this->record($definition, $programs, $kabag, $record, true);
            if ($kabag && ($definition['editable_prodi'] ?? false)) {
                $data += $this->programData($definition, $programs, $program ?? $row->{$definition['prodi']});
            } elseif (isset($definition['dikti']) && $programs->has($row->{$definition['prodi']})) {
                $data[$definition['dikti']] = $programs->get($row->{$definition['prodi']})->kode_dikti;
            }
            $merged = $data + (array) $row;
            $identity = $definition['identity'] ?? [];
            if (array_intersect_key($merged, array_flip($identity)) != array_intersect_key((array) $row, array_flip($identity))) {
                $this->checkDuplicate($definition, $merged, $record);
            }

            $updated = $definition['timestamps'][1] ?? 'updated_at';
            $this->query($definition, $programs, $kabag)->where($definition['key'], $record)
                ->update($data + [$updated => now()]);
        }, 3);

        return $this->listing($master, 'Data berhasil diperbarui.');
    }

    public function template(Request $request, string $master): BinaryFileResponse
    {
        [$definition] = $this->context($request, $master, true);
        abort_unless($definition['excel'] ?? false, 404);

        return $this->workbook->template($this->excelColumns($master, $definition), $master);
    }

    public function import(Request $request, string $master): RedirectResponse
    {
        [$definition, $programs] = $this->context($request, $master, true);
        abort_unless($definition['excel'] ?? false, 404);

        $rules = ['excel' => ['required', 'file', 'extensions:xlsx', 'max:5120']];
        if ($master === 'matakuliah') {
            $rules['kurikulum'] = ['required', 'digits:4'];
        }
        $validated = $request->validate($rules);
        $context = $this->programData($definition, $programs, $request->input('prodi'));
        if (isset($validated['kurikulum'])) {
            $context['kurikulum'] = $validated['kurikulum'];
        }
        $rows = [];
        foreach ($this->workbook->rows($validated['excel'], $this->excelColumns($master, $definition)) as $line => $values) {
            $validator = Validator::make($values + $context, $this->rules($definition), [], array_map(fn ($field) => $field[0], $definition['fields']));
            if ($validator->fails()) {
                throw ValidationException::withMessages(['excel' => "Baris {$line}: ".$validator->errors()->first()]);
            }
            $rows[$line] = $validator->validated() + $context;
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['excel' => 'File tidak memiliki baris data.']);
        }

        DB::transaction(function () use ($definition, $rows) {
            foreach ($rows as $line => $data) {
                try {
                    $this->insert($definition, $data);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['excel' => "Baris {$line}: ".$exception->validator->errors()->first()]);
                }
            }
        }, 3);

        return $this->listing($master, count($rows).' baris berhasil diimpor.');
    }

    private function context(Request $request, string $master, bool $write = false): array
    {
        $definition = config("academic-master.{$master}");
        abort_unless(is_array($definition) && isset($definition['table']), 404);
        $user = $request->user();
        $kabag = $this->access->isKabag($user);
        $allPrograms = $this->access->programs();
        $programs = $allPrograms;

        if (! $kabag) {
            $programs = $programs->only($this->access->assignedPrograms($user)->all());
            abort_if($programs->isEmpty(), 403, 'Hubungi Kabag untuk mendapatkan akses prodi.');
            abort_if($write && ! isset($definition['prodi']), 403);
        }

        if ($master === 'matakuliah') {
            [$programs, $definition['program_aliases']] = $this->access->coursePrograms($allPrograms, $programs);
            abort_if(! $kabag && $programs->isEmpty(), 403, 'Kode DIKTI prodi Anda belum dikonfigurasi.');
        }

        if ($master === 'atribut-transkrip') {
            [$programs, $definition['program_aliases']] = $this->access->transcriptPrograms(
                $allPrograms, $programs, $definition['program_aliases']
            );

            abort_unless(
                DB::connection()->getSchemaBuilder()->hasColumn('transkripatribut', 'prodi_id'),
                503,
                'Pengaturan atribut transkrip per prodi belum siap. Hubungi administrator Akademik FHUP.'
            );
        }

        if ($master === 'mahasiswa' && ! DB::connection()->getSchemaBuilder()->hasTable('agama')) {
            unset($definition['fields']['agama_id']);
        }

        return [$definition, $programs, $kabag];
    }

    private function query(array $definition, Collection $programs, bool $kabag): Builder
    {
        $query = DB::table($definition['table']);
        if (! $kabag && isset($definition['prodi'])) {
            $query->whereIn($definition['prodi'], $programs->keys()->map(fn ($key) => (string) $key)->all());
        }

        return $query;
    }

    private function record(array $definition, Collection $programs, bool $kabag, string $record, bool $lock = false): object
    {
        $query = $this->query($definition, $programs, $kabag)->where($definition['key'], $record);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first() ?? abort(404);
    }

    private function form(string $master, array $definition, Collection $programs, ?object $row = null, bool $changeProgram = false): View
    {
        $lookups = [];
        foreach ($definition['fields'] as $field => $details) {
            if (isset($details[2]) && is_string($details[2]) && str_contains($details[2], ':')) {
                [$table, $label] = explode(':', $details[2]);
                $lookups[$field] = DB::table($table)->orderBy('id')->get(['id', $label])
                    ->mapWithKeys(fn ($entry) => [$entry->id => $entry->id.' — '.$entry->{$label}]);
            }
        }

        return view('master.form', compact('master', 'definition', 'programs', 'row', 'lookups', 'changeProgram'));
    }

    private function rules(array $definition, bool $editing = false): array
    {
        $rules = array_column($definition['fields'], 1);
        $rules = array_combine(array_keys($definition['fields']), $rules);
        if ($editing && ($definition['assigned_key'] ?? false)) {
            unset($rules[$definition['key']]);
        }

        return $rules;
    }

    private function programData(array $definition, Collection $programs, mixed $program): array
    {
        if (is_string($program)) {
            $program = $definition['program_aliases'][$program] ?? $program;
        }

        $validated = Validator::make(['prodi' => $program], [
            'prodi' => ['required', 'string', Rule::in($programs->keys()->map(fn ($key) => (string) $key)->all())],
        ])->validate();
        $code = $validated['prodi'];
        $data = [$definition['prodi'] => $code];
        if (isset($definition['dikti'])) {
            $data[$definition['dikti']] = $programs->get($code)->kode_dikti;
        }
        if (isset($definition['legacy_prodi'])) {
            $data[$definition['legacy_prodi']] = $programs->get($code)->legacy_id;
        }

        return $data;
    }

    private function excelColumns(string $master, array $definition): array
    {
        $columns = array_keys($definition['fields']);

        return $master === 'matakuliah' ? array_values(array_diff($columns, ['kurikulum'])) : $columns;
    }

    private function insert(array $definition, array $data): void
    {
        $this->checkDuplicate($definition, $data);
        [$created, $updated] = $definition['timestamps'] ?? ['created_at', 'updated_at'];
        DB::table($definition['table'])->insert($data + [$created => now(), $updated => now()]);
    }

    private function checkDuplicate(array $definition, array $data, ?string $record = null): void
    {
        $identity = $definition['identity'] ?? (($definition['assigned_key'] ?? false) ? [$definition['key']] : []);
        if ($identity === []) {
            return;
        }
        $query = DB::table($definition['table'])->where(array_intersect_key($data, array_flip($identity)));
        if ($record !== null) {
            $query->where($definition['key'], '<>', $record);
        }
        if ($query->lockForUpdate()->first()) {
            throw ValidationException::withMessages([end($identity) => 'Kode data sudah terdaftar pada cakupan yang sama.']);
        }
    }

    private function listing(string $master, string $message): RedirectResponse
    {
        return redirect()->route('master.index', $master)->with('status', $message);
    }
}
