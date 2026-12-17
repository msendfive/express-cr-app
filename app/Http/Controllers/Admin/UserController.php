<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{InvoiceConfirmation, PrintLog, Shipment, User};
use App\Support\Permissions;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function allow(string $permission): void
    {
        abort_unless(auth()->user()->can($permission), 403);
    }

    /** Grup ADM hanya boleh diberikan oleh Administrator sendiri (cegah naik hak lewat "Ubah pengguna"). */
    private function assignableRoles()
    {
        return Role::query()
            ->when(! auth()->user()->hasRole('ADM'), fn ($q) => $q->where('name', '!=', 'ADM'))
            ->orderBy('name')->pluck('name');
    }

    /** Akun Administrator hanya boleh diubah/dihapus oleh Administrator. */
    private function guardTarget(User $user, string $aksi = 'mengubah'): void
    {
        abort_if($user->hasRole('ADM') && ! auth()->user()->hasRole('ADM'), 403, "Hanya Administrator yang dapat {$aksi} akun Administrator.");
    }

    public function index(Request $request)
    {
        $this->allow('users.view');
        $q = User::with('roles')->orderBy('username');
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->whereLike('username', "%{$s}%")->orWhereLike('name', "%{$s}%"));
        }

        return view('users.index', [
            'users' => $q->paginate(15)->withQueryString(),
            // Akun lama yang masih memegang lebih dari satu grup (aturan sekarang: satu grup per pengguna).
            'multi' => User::has('roles', '>', 1)->count(),
        ]);
    }

    public function create()
    {
        $this->allow('users.create');

        return view('users.form', ['user' => null, 'roles' => $this->assignableRoles()]);
    }

    private function rules(?User $user): array
    {
        // Grup akun sendiri tidak diubah dari sini (kotak pilihan dinonaktifkan), jadi tidak wajib.
        $self = $user && $user->is(auth()->user());

        return [
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'name' => ['required', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            // Satu pengguna = satu grup. Kebutuhan gabungan dipenuhi dengan membuat grup baru.
            'role' => $self ? ['nullable'] : ['required', 'string', Rule::in($this->assignableRoles()->all())],
        ];
    }

    private function messages(): array
    {
        return [
            'role.required' => 'Pilih satu grup.',
            'role.string' => 'Satu pengguna hanya boleh memiliki satu grup.',
            'role.in' => 'Grup yang dipilih tidak valid atau tidak boleh Anda berikan.',
        ];
    }

    public function store(Request $request)
    {
        $this->allow('users.create');
        $data = $request->validate($this->rules(null), $this->messages());

        $user = User::create([
            'username' => strtoupper($data['username']), 'name' => $data['name'], 'email' => $data['email'] ?? null,
            'password' => $data['password'], 'is_active' => $request->boolean('is_active'),
        ]);
        $user->syncRoles([$data['role']]);

        return redirect()->route('users.index')->with('ok', "Pengguna {$user->username} ditambahkan.");
    }

    public function show(User $user)
    {
        $this->allow('users.view');

        return view('users.show', [
            'user' => $user->load('roles'),
            'groups' => Permissions::grouped($user->getAllPermissions()->pluck('name')->all()),
        ]);
    }

    public function edit(User $user)
    {
        $this->allow('users.update');
        $this->guardTarget($user);

        return view('users.form', ['user' => $user->load('roles'), 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, User $user)
    {
        $this->allow('users.update');
        $this->guardTarget($user);
        $data = $request->validate($this->rules($user), $this->messages());
        $self = $user->is($request->user());

        $user->fill([
            'username' => strtoupper($data['username']), 'name' => $data['name'], 'email' => $data['email'] ?? null,
            // Admin tidak boleh menonaktifkan akunnya sendiri
            'is_active' => $self ? true : $request->boolean('is_active'),
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        // Grup milik akun sendiri tidak diubah agar admin tidak mengunci dirinya
        if (! $self) {
            $user->syncRoles([$data['role']]);
        }

        return redirect()->route('users.index')->with('ok', "Pengguna {$user->username} diperbarui.");
    }

    /**
     * Hapus akun. Ditolak bila: akun yang sedang dipakai, akun Administrator oleh non-Administrator,
     * atau akun sudah tercatat di transaksi (pengiriman termasuk yang sudah dihapus, konfirmasi tagihan,
     * riwayat cetak). Untuk akun seperti itu pakai "Nonaktifkan" (Ubah) agar jejak siapa-mengerjakan-apa utuh.
     */
    public function destroy(User $user)
    {
        $this->allow('users.delete');
        $this->guardTarget($user, 'menghapus');

        if ($user->is(auth()->user())) {
            return back()->withErrors(['delete' => 'Akun yang sedang Anda pakai tidak dapat dihapus.']);
        }

        $dipakai = array_filter([
            'pengiriman' => Shipment::withTrashed()->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('updated_by', $user->id))->count(),
            'konfirmasi tagihan' => InvoiceConfirmation::where('posted_by', $user->id)->count(),
            'riwayat cetak' => PrintLog::where('printed_by', $user->id)->count(),
        ]);

        if ($dipakai) {
            $bagian = collect($dipakai)->map(fn ($n, $label) => "{$n} {$label}")->implode(', ');

            return back()->withErrors(['delete' => "Pengguna {$user->username} sudah tercatat di {$bagian}. Nonaktifkan saja lewat Ubah agar riwayatnya tetap utuh."]);
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Akun masih terkait data lain dan tidak bisa dihapus. Nonaktifkan saja.']);
        }

        return back()->with('ok', "Pengguna {$user->username} dihapus.");
    }
}
