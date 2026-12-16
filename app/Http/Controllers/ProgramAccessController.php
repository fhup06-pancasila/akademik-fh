<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AcademicAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramAccessController extends Controller
{
    public function index(Request $request, AcademicAccess $access): View
    {
        abort_unless($access->isKabag($request->user()), 403);
        $access->ensureAssignmentsReady();

        $staff = User::where('status_aktif', 'aktif')->where('can_access_akademik', true)
            ->whereIn('akademik_role', ['staff', 'kasubag'])->orderBy('name')->paginate(12);
        $assignments = DB::table('akademik_akses_prodi')->whereIn('user_id', $staff->getCollection()->modelKeys())
            ->get()->groupBy('user_id');

        return view('master.access', ['staff' => $staff, 'assignments' => $assignments, 'programs' => $access->programs()]);
    }

    public function update(Request $request, AcademicAccess $access, string $userId): RedirectResponse
    {
        abort_unless($access->isKabag($request->user()), 403);
        $access->ensureAssignmentsReady();

        $user = User::where('status_aktif', 'aktif')->where('can_access_akademik', true)
            ->whereIn('akademik_role', ['staff', 'kasubag'])->findOrFail($userId);
        $validated = $request->validate([
            'prodi' => ['sometimes', 'array'],
            'prodi.*' => ['string', 'distinct', Rule::in($access->programs()->keys()->map(fn ($code) => (string) $code)->all())],
        ]);

        DB::transaction(function () use ($user, $validated) {
            DB::table('akademik_akses_prodi')->where('user_id', $user->getKey())->delete();

            $rows = array_map(fn ($code) => ['user_id' => $user->getKey(), 'prodi_id' => $code], $validated['prodi'] ?? []);
            if ($rows !== []) {
                DB::table('akademik_akses_prodi')->insert($rows);
            }
        }, 3);

        return back()->with('status', 'Akses prodi diperbarui.');
    }
}
