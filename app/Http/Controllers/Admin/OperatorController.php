<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class OperatorController extends Controller
{
    /**
     * Find an operator owned by the current institution.
     */
    protected function findOwnedOperator(string $id): User
    {
        $user = auth()->user();
        $query = User::where('role', 'operator');

        if ($user->role !== 'super_admin') {
            $query->where('created_by', (int) $user->getInstitutionId());
        }

        return $query->findOrFail($id);
    }

    /**
     * Validate and return owned operator IDs for bulk actions.
     */
    protected function validateBulkOperatorIds(Request $request): array
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($user, $institutionId) {
                    $query->where('role', 'operator');
                    if ($user->role !== 'super_admin') {
                        $query->where('created_by', $institutionId);
                    }
                }),
            ],
        ]);

        return array_values(array_unique(array_map('intval', $validated['ids'])));
    }

    /**
     * Build filtered operators query shared by index and exportPdf.
     */
    protected function buildFilteredOperatorsQuery(Request $request)
    {
        $user = auth()->user();
        $query = User::where('role', 'operator');

        if ($user->role !== 'super_admin') {
            $query->where('created_by', (int) $user->getInstitutionId());
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderByRaw('LOWER(name) ASC');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $operators = $this->buildFilteredOperatorsQuery($request)->get();

        return view('admin.operator.index', compact('operators'));
    }

    /**
     * Printable F4 PDF view for operators list.
     */
    public function exportPdf(Request $request)
    {
        $operators = $this->buildFilteredOperatorsQuery($request)->get();
        $institution = Institution::where('user_id', (int) auth()->user()->getInstitutionId())->first();

        return view('admin.operator.export_pdf', compact('operators', 'institution'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.operator.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        User::create([
            'name' => trim($request->name),
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => (int) auth()->user()->getInstitutionId(),
        ]);

        return redirect()->route('admin.operator.index')->with('success', 'Operator berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('admin.operator.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $operator = $this->findOwnedOperator($id);

        return view('admin.operator.edit', compact('operator'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $operator = $this->findOwnedOperator($id);

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,' . $operator->id],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['confirmed', Rules\Password::defaults()];
        }

        $request->validate($rules);

        $operator->name = trim($request->name);
        $operator->email = $request->email;

        if ($request->filled('password')) {
            $operator->password = Hash::make($request->password);
        }

        $operator->save();

        return redirect()->route('admin.operator.index')->with('success', 'Data Operator berhasil diperbarui.');
    }

    /**
     * Reset a single operator password to default 12345678.
     */
    public function resetPassword(string $id)
    {
        $operator = $this->findOwnedOperator($id);
        $operator->update([
            'password' => Hash::make('12345678'),
        ]);

        return redirect()->back()->with('success', "Password akun operator {$operator->name} berhasil direset menjadi: 12345678");
    }

    public function bulkResetPassword(Request $request)
    {
        $ids = $this->validateBulkOperatorIds($request);

        DB::transaction(function () use ($ids) {
            User::whereIn('id', $ids)->update([
                'password' => Hash::make('12345678'),
            ]);
        });

        return redirect()->back()->with('success', count($ids) . ' akun operator berhasil direset passwordnya menjadi: 12345678');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $this->validateBulkOperatorIds($request);

        DB::transaction(function () use ($ids) {
            User::whereIn('id', $ids)->delete();
        });

        return redirect()->back()->with('success', count($ids) . ' akun operator berhasil dihapus.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $operator = $this->findOwnedOperator($id);
        $operator->delete();

        return redirect()->route('admin.operator.index')->with('success', 'Operator berhasil dihapus.');
    }
}
