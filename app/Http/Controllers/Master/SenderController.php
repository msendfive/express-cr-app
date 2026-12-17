<?php

namespace App\Http\Controllers\Master;

use App\Models\{CompanyProfile, Sender};
use Illuminate\Validation\Rule;

class SenderController extends MasterController
{
    protected function model(): string { return Sender::class; }
    protected function title(): string { return 'Pengirim'; }
    protected function route(): string { return 'senders'; }
    protected function perm(): string { return 'senders'; }
    protected function columns(): array { return ['code' => 'Kode', 'name' => 'Nama', 'company_name' => 'Perusahaan']; }
    protected function with(): array { return ['company']; }
    protected function attributes(): array
    {
        return ['company_id' => 'Perusahaan', 'address' => 'Alamat', 'city' => 'Kota', 'phone' => 'Telepon'];
    }

    protected function searchable(): array { return ['code', 'name']; }
    protected function checkboxes(): array { return ['is_active', 'is_personal']; }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'group' => 'Pengirim', 'label' => 'Kode', 'type' => 'text'],
            ['name' => 'name', 'group' => 'Pengirim', 'label' => 'Nama', 'type' => 'text', 'hint' => 'Nama orang atau departemen pengirim, mis. NAMA/MKT.'],
            ['name' => 'is_personal', 'group' => 'Pengirim', 'label' => 'Pengirim pribadi (tanpa perusahaan)', 'type' => 'checkbox', 'on' => 'Pribadi', 'off' => 'Perusahaan'],
            ['name' => 'company_id', 'group' => 'Pengirim', 'label' => 'Perusahaan', 'type' => 'select', 'options' => CompanyProfile::active()->orderBy('name')->pluck('name', 'id')->all(), 'hint' => 'Wajib bila bukan pengirim pribadi. Menentukan kop cetak dan laporan per perusahaan.'],
            ['name' => 'address', 'group' => 'Alamat & kontak', 'label' => 'Alamat', 'type' => 'textarea', 'hint' => 'Khusus pengirim pribadi: tercetak sebagai kop menggantikan alamat perusahaan.'],
            ['name' => 'city', 'group' => 'Alamat & kontak', 'label' => 'Kota', 'type' => 'text'],
            ['name' => 'phone', 'group' => 'Alamat & kontak', 'label' => 'Telepon', 'type' => 'text'],
            ['name' => 'is_active', 'group' => 'Status', 'label' => 'Aktif', 'type' => 'checkbox'],
        ];
    }

    protected function rules(?int $id): array
    {
        $personal = request()->boolean('is_personal');

        return [
            'code' => ['required', 'max:10', Rule::unique('senders', 'code')->ignore($id)],
            'name' => ['required', 'max:100'],
            // Pribadi: tanpa perusahaan, alamat wajib. Bukan pribadi: perusahaan wajib.
            'company_id' => $personal ? ['nullable'] : ['required', Rule::exists('company_profiles', 'id')],
            'address' => $personal ? ['required', 'max:255'] : ['nullable', 'max:255'],
            'city' => ['nullable', 'max:100'],
            'phone' => ['nullable', 'max:30'],
        ];
    }

    /** Pengirim pribadi tidak punya perusahaan; pengirim perusahaan memakai alamat perusahaan, bukan isian pribadi. */
    protected function prepare(array $data): array
    {
        if ($data['is_personal']) {
            $data['company_id'] = null;
        } else {
            $data['address'] = $data['city'] = $data['phone'] = null;
        }

        return $data;
    }
}
