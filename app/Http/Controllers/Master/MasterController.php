<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class MasterController extends Controller
{
    abstract protected function model(): string;
    abstract protected function title(): string;
    abstract protected function route(): string;
    abstract protected function perm(): string;
    /** @return array<string,string> kolom => label untuk tabel daftar */
    abstract protected function columns(): array;
    /** @return string[] kolom yang dicari; yang pertama dipakai untuk urutan */
    abstract protected function searchable(): array;
    /** @return array<int,array{name:string,label:string,type:string,group?:string,options?:array}> */
    abstract protected function fields(): array;
    abstract protected function rules(?int $id): array;

    /** @return array<string,string> kolom => jenis format ('rupiah') untuk tabel daftar */
    protected function formats(): array
    {
        return [];
    }

    /**
     * Kolom daftar yang diurutkan di server (seluruh data, bukan per halaman): kunci = nama kolom di columns()
     * (atau 'is_active' untuk STATUS) => aturan urut dari App\Support\TableSort. Kosong = tabel memakai
     * pengurutan JavaScript per halaman seperti sebelumnya.
     *
     * @return array<string, \Closure>
     */
    protected function sortable(): array
    {
        return [];
    }

    /** Relasi yang dimuat sekaligus di daftar (untuk kolom turunan seperti nama perusahaan). */
    protected function with(): array
    {
        return [];
    }

    /** @return array<string,string> nama kolom => label untuk pesan validasi */
    protected function attributes(): array
    {
        return [];
    }

    /** Kotak centang pada form; yang tidak dicentang disimpan false. */
    protected function checkboxes(): array
    {
        return ['is_active'];
    }

    /** Rapikan data tervalidasi sebelum disimpan (opsional). */
    protected function prepare(array $data): array
    {
        return $data;
    }

    /** Nama view tambahan yang tampil di atas tabel daftar (opsional). */
    protected function extra(): ?string
    {
        return null;
    }

    private function allow(string $action): void
    {
        abort_unless(auth()->user()->can($this->perm().'.'.$action), 403);
    }

    private function meta(): array
    {
        return [
            'title' => $this->title(), 'route' => $this->route(), 'perm' => $this->perm(),
            'columns' => $this->columns(), 'fields' => $this->fields(),
            'formats' => $this->formats(), 'extra' => $this->extra(),
        ];
    }

    public function index(Request $request)
    {
        $this->allow('view');
        $q = ($this->model())::query()->with($this->with());
        $sort = TableSort::from($request, $this->sortable());

        if ($s = $request->query('q')) {
            $q->where(function ($w) use ($s) {
                foreach ($this->searchable() as $col) {
                    $w->orWhereLike($col, "%{$s}%");
                }
            });
        }

        return view('master.index', [
            'm' => $this->meta(),
            'sort' => $sort,
            'rows' => $sort->apply($q, fn ($q) => $q->orderBy($this->searchable()[0]))->paginate(15)->withQueryString(),
        ]);
    }

    public function show(string $id)
    {
        $this->allow('view');
        $row = ($this->model())::with(['creator', 'updater'])->findOrFail($id);

        return view('master.show', ['m' => $this->meta(), 'row' => $row, 'details' => $this->details($row)]);
    }

    /** @return array<int,array{label:string,value:string,full:bool,group:string}> */
    private function details(Model $row): array
    {
        $details = [];
        foreach ($this->fields() as $f) {
            $raw = $row->getAttributes()[$f['name']] ?? null;

            if ($f['type'] === 'checkbox') {
                $value = $raw ? ($f['on'] ?? 'Aktif') : ($f['off'] ?? 'Nonaktif');
            } elseif ($f['type'] === 'select') {
                // Opsi form hanya memuat data aktif; relasi dipakai bila nilai sudah nonaktif.
                $related = $row->getRelationValue(Str::beforeLast($f['name'], '_id'));
                $value = ($f['options'][$raw] ?? null) ?? $related?->name ?? $raw;
            } else {
                $value = $raw;
            }

            $details[] = [
                'label' => $f['label'],
                'value' => ($value === null || $value === '') ? '-' : (string) $value,
                'full' => in_array($f['type'], ['textarea']) || ($f['full'] ?? false),
                'group' => $f['group'] ?? '',
            ];
        }

        return $details;
    }

    public function create()
    {
        $this->allow('create');

        return view('master.form', ['m' => $this->meta(), 'row' => null, 'values' => ['is_active' => 1]]);
    }

    public function store(Request $request)
    {
        $this->allow('create');
        $data = $request->validate($this->rules(null), [], $this->attributes());
        foreach ($this->checkboxes() as $c) {
            $data[$c] = $request->boolean($c);
        }
        ($this->model())::create($this->prepare($data));

        return redirect()->route($this->route().'.index')->with('ok', $this->title().' berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $this->allow('update');
        $row = ($this->model())::findOrFail($id);

        return view('master.form', ['m' => $this->meta(), 'row' => $row, 'values' => $row->getAttributes()]);
    }

    public function update(Request $request, string $id)
    {
        $this->allow('update');
        $row = ($this->model())::findOrFail($id);
        $data = $request->validate($this->rules((int) $id), [], $this->attributes());
        foreach ($this->checkboxes() as $c) {
            $data[$c] = $request->boolean($c);
        }
        $row->update($this->prepare($data));

        return redirect()->route($this->route().'.index')->with('ok', $this->title().' berhasil diubah.');
    }

    public function destroy(string $id)
    {
        $this->allow('delete');
        $row = ($this->model())::findOrFail($id);

        try {
            $row->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Data sudah dipakai transaksi dan tidak bisa dihapus. Nonaktifkan saja.']);
        }

        return back()->with('ok', 'Data dihapus.');
    }
}
