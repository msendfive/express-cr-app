<?php

namespace App\Http\Controllers\Master;

use App\Enums\Area;
use App\Models\Contact;
use App\Models\Sender;
use App\Support\TableSort;
use Illuminate\Validation\Rule;

class ContactController extends MasterController
{
    protected function model(): string { return Contact::class; }
    protected function title(): string { return 'Kontak'; }
    protected function route(): string { return 'contacts'; }
    protected function perm(): string { return 'contacts'; }
    protected function columns(): array { return ['code' => 'Kode', 'destination_code' => 'Tujuan', 'name' => 'Nama', 'contact_name' => 'Kontak (PIC)', 'city' => 'Kota', 'phone' => 'Telepon']; }
    protected function searchable(): array { return ['code', 'name', 'contact_name', 'destination_code', 'city']; }

    protected function sortable(): array
    {
        return [
            'code' => TableSort::text('code'),
            'destination_code' => TableSort::text('destination_code'),
            'name' => TableSort::text('name'),
            'contact_name' => TableSort::text('contact_name'),
            'city' => TableSort::text('city'),
            'phone' => TableSort::text('phone'),
            // STATUS: Aktif lebih dulu saat naik (sama dengan urutan abjad labelnya).
            'is_active' => TableSort::custom(fn ($q, $w) => 'case when '.$w('contacts.is_active').' then 0 else 1 end', text: false),
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'group' => 'Identitas', 'label' => 'Kode', 'type' => 'text'],
            ['name' => 'destination_code', 'group' => 'Identitas', 'label' => 'Kode Tujuan', 'type' => 'text'],
            ['name' => 'name', 'group' => 'Identitas', 'label' => 'Nama', 'type' => 'text'],
            ['name' => 'contact_name', 'group' => 'Identitas', 'label' => 'Kontak (PIC)', 'type' => 'text'],
            ['name' => 'sender_id', 'group' => 'Identitas', 'label' => 'Pengirim', 'type' => 'select', 'options' => Sender::active()->pluck('name', 'id')->all()],
            ['name' => 'area', 'group' => 'Identitas', 'label' => 'Area', 'type' => 'select', 'options' => collect(Area::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(), 'required' => true],
            ['name' => 'address', 'group' => 'Alamat', 'label' => 'Alamat', 'type' => 'textarea'],
            ['name' => 'city', 'group' => 'Alamat', 'label' => 'Kota', 'type' => 'text'],
            ['name' => 'province', 'group' => 'Alamat', 'label' => 'Propinsi', 'type' => 'text'],
            ['name' => 'country', 'group' => 'Alamat', 'label' => 'Negara', 'type' => 'text'],
            ['name' => 'postal_code', 'group' => 'Alamat', 'label' => 'Kode Pos', 'type' => 'text'],
            ['name' => 'phone', 'group' => 'Kontak', 'label' => 'Telepon', 'type' => 'text'],
            ['name' => 'fax', 'group' => 'Kontak', 'label' => 'Fax', 'type' => 'text'],
            ['name' => 'email', 'group' => 'Kontak', 'label' => 'E-mail', 'type' => 'text'],
            ['name' => 'website', 'group' => 'Kontak', 'label' => 'Website', 'type' => 'text'],
            ['name' => 'is_active', 'group' => 'Status', 'label' => 'Aktif', 'type' => 'checkbox'],
        ];
    }

    protected function rules(?int $id): array
    {
        return [
            'code' => ['required', 'max:10', Rule::unique('contacts', 'code')->ignore($id)],
            'destination_code' => ['nullable', 'max:20'],  // data lama punya kode tujuan sampai 20 karakter
            'name' => ['required', 'max:150'],
            'contact_name' => ['nullable', 'max:255'],
            'address' => ['nullable'],
            'city' => ['nullable', 'max:100'],
            'province' => ['nullable', 'max:100'],
            'country' => ['nullable', 'max:100'],
            'postal_code' => ['nullable', 'max:20'],
            'phone' => ['nullable', 'max:100'],
            'fax' => ['nullable', 'max:100'],
            'email' => ['nullable', 'max:150'],
            'website' => ['nullable', 'max:150'],
            'sender_id' => ['nullable', 'exists:senders,id'],
            'area' => ['required', Rule::enum(Area::class)],
        ];
    }
}
