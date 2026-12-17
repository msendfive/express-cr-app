<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Daftar perusahaan (induk + anak). Satu izin: company.manage. */
class CompanyController extends Controller
{
    private function allow(): void
    {
        abort_unless(auth()->user()->can('company.manage'), 403);
    }

    private function rules(?int $id): array
    {
        return [
            'code' => ['nullable', 'max:20'],
            'name' => ['required', 'max:150', Rule::unique('company_profiles', 'name')->ignore($id)],
            'contact_person' => ['nullable', 'max:100'],
            'address' => ['nullable'], 'city' => ['nullable', 'max:100'], 'province' => ['nullable', 'max:100'],
            'country' => ['nullable', 'max:100'], 'postal_code' => ['nullable', 'max:20'],
            'phone' => ['nullable', 'max:100'], 'fax' => ['nullable', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'], 'website' => ['nullable', 'max:150'],
            'npwp' => ['nullable', 'max:30'], 'nppkp' => ['nullable', 'max:30'], 'pkp_date' => ['nullable', 'date'],
            'origin_code' => ['nullable', 'alpha_num', 'max:10'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function index(Request $request)
    {
        $this->allow();
        $q = trim((string) $request->query('q', ''));

        return view('companies.index', [
            'companies' => CompanyProfile::withCount('senders')
                ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w
                    ->whereLike('name', "%{$q}%")->orWhereLike('code', "%{$q}%")
                    ->orWhereLike('city', "%{$q}%")->orWhereLike('origin_code', "%{$q}%")))
                ->orderByDesc('is_parent')->orderBy('name')->get(),
            'q' => $q,
        ]);
    }

    public function show(CompanyProfile $company)
    {
        $this->allow();

        return view('companies.show', [
            'company' => $company,
            'senders' => $company->senders()->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $this->allow();

        return view('companies.form', [
            'company' => new CompanyProfile(['is_active' => true, 'is_parent' => ! CompanyProfile::where('is_parent', true)->exists()]),
        ]);
    }

    public function store(Request $request)
    {
        $this->allow();
        $data = $request->validate($this->rules(null));

        DB::transaction(function () use ($request, $data) {
            $data = $this->flags($request, $data, null);
            $data = $this->storeLogo($request, $data, null);
            $company = CompanyProfile::create($data);
            $this->keepSingleParent($company);
        });

        return redirect()->route('companies.index')->with('ok', 'Perusahaan ditambahkan.');
    }

    public function edit(CompanyProfile $company)
    {
        $this->allow();

        return view('companies.form', ['company' => $company]);
    }

    public function update(Request $request, CompanyProfile $company)
    {
        $this->allow();
        $data = $request->validate($this->rules($company->id));

        DB::transaction(function () use ($request, $data, $company) {
            $data = $this->flags($request, $data, $company);
            $data = $this->storeLogo($request, $data, $company);
            $company->update($data);
            $this->keepSingleParent($company);
        });

        return redirect()->route('companies.index')->with('ok', 'Perusahaan diperbarui.');
    }

    public function destroy(CompanyProfile $company)
    {
        $this->allow();

        if ($company->is_parent) {
            return back()->withErrors(['delete' => 'Perusahaan induk tidak bisa dihapus. Jadikan perusahaan lain sebagai induk terlebih dahulu.']);
        }

        if ($company->senders()->exists()) {
            return back()->withErrors(['delete' => 'Perusahaan masih dipakai Pengirim dan tidak bisa dihapus. Nonaktifkan saja.']);
        }

        if ($company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
        }
        $company->delete();

        return back()->with('ok', 'Perusahaan dihapus.');
    }

    /**
     * Penanda induk dan status aktif. Induk yang sedang berlaku tidak bisa "dilepas" langsung
     * (harus menunjuk perusahaan lain sebagai induk), dan induk selalu aktif.
     */
    private function flags(Request $request, array $data, ?CompanyProfile $company): array
    {
        $firstEver = ! CompanyProfile::where('is_parent', true)->exists();
        $isParent = $request->boolean('is_parent') || ($company?->is_parent ?? false) || $firstEver;

        $data['is_parent'] = $isParent;
        $data['is_active'] = $isParent ? true : $request->boolean('is_active');
        $data['origin_code'] = isset($data['origin_code']) && $data['origin_code'] !== '' ? strtoupper($data['origin_code']) : null;

        return $data;
    }

    private function storeLogo(Request $request, array $data, ?CompanyProfile $company): array
    {
        unset($data['logo']);

        if ($request->hasFile('logo')) {
            if ($company?->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        return $data;
    }

    /** Hanya satu induk: bila perusahaan ini ditandai induk, yang lain dilepas. */
    private function keepSingleParent(CompanyProfile $company): void
    {
        if ($company->is_parent) {
            CompanyProfile::where('id', '!=', $company->id)->where('is_parent', true)->update(['is_parent' => false]);
        }
    }
}
