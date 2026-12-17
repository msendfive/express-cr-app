<?php
// Salin ke: app/Http/Controllers/Master/ExpeditionController.php
// Isi lain tidak berubah dari file asli; hanya ditambah method destroy() dan 3 use baru.

namespace App\Http\Controllers\Master;

use App\Enums\PaymentMethod;
use App\Models\Currency;
use App\Models\Expedition;
use App\Models\InvoiceConfirmation;
use App\Models\Shipment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExpeditionController extends MasterController
{
    protected function model(): string { return Expedition::class; }
    protected function title(): string { return 'Ekspedisi'; }
    protected function route(): string { return 'expeditions'; }
    protected function perm(): string { return 'expeditions'; }
    protected function columns(): array { return ['code' => 'Kode', 'name' => 'Nama', 'account_no' => 'No. Account', 'phone' => 'Telepon']; }
    protected function searchable(): array { return ['code', 'name', 'account_no']; }

    /**
     * Hapus ekspedisi.
     *
     * Penyebab "Data sudah dipakai transaksi": Shipment memakai SoftDeletes, jadi kiriman yang
     * sudah "dihapus" tetap ada di tabel (deleted_at terisi) dan FK expedition_id (restrictOnDelete)
     * tetap menahan. Di sini kiriman aktif / konfirmasi diperiksa dulu dengan pesan yang jelas;
     * bila yang tersisa hanya kiriman yang sudah dihapus (arsip), arsip itu dibuang permanen
     * bersama ekspedisinya dalam satu transaksi.
     */
    public function destroy(string $id)
    {
        abort_unless(auth()->user()->can($this->perm().'.delete'), 403);
        $row = Expedition::findOrFail($id);

        $kiriman = Shipment::where('expedition_id', $row->id)->count();
        $konfirmasi = InvoiceConfirmation::where('expedition_id', $row->id)->count();

        if ($kiriman > 0 || $konfirmasi > 0) {
            $bagian = array_filter([
                $kiriman > 0 ? "{$kiriman} pengiriman" : null,
                $konfirmasi > 0 ? "{$konfirmasi} konfirmasi tagihan" : null,
            ]);

            return back()->withErrors(['delete' => 'Ekspedisi masih dipakai oleh '.implode(' dan ', $bagian).'. Hapus datanya dulu, atau nonaktifkan saja.']);
        }

        try {
            DB::transaction(function () use ($row) {
                // Kiriman yang sudah dihapus (soft delete) masih menahan FK; buang permanen.
                Shipment::onlyTrashed()->where('expedition_id', $row->id)->forceDelete();
                $row->delete();
            });
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Data masih terkait data lain dan tidak bisa dihapus. Nonaktifkan saja.']);
        }

        return back()->with('ok', 'Data dihapus.');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'group' => 'Identitas', 'label' => 'Kode', 'type' => 'text'],
            ['name' => 'account_no', 'group' => 'Identitas', 'label' => 'No. Account', 'type' => 'text'],
            ['name' => 'name', 'group' => 'Identitas', 'label' => 'Nama', 'type' => 'text'],
            ['name' => 'contact_name', 'group' => 'Identitas', 'label' => 'Kontak', 'type' => 'text'],
            ['name' => 'address', 'group' => 'Alamat', 'label' => 'Alamat', 'type' => 'textarea'],
            ['name' => 'city', 'group' => 'Alamat', 'label' => 'Kota', 'type' => 'text'],
            ['name' => 'province', 'group' => 'Alamat', 'label' => 'Propinsi', 'type' => 'text'],
            ['name' => 'country', 'group' => 'Alamat', 'label' => 'Negara', 'type' => 'text'],
            ['name' => 'postal_code', 'group' => 'Alamat', 'label' => 'Kode Pos', 'type' => 'text'],
            ['name' => 'phone', 'group' => 'Kontak', 'label' => 'Telepon', 'type' => 'text'],
            ['name' => 'fax', 'group' => 'Kontak', 'label' => 'Fax', 'type' => 'text'],
            ['name' => 'email', 'group' => 'Kontak', 'label' => 'E-mail', 'type' => 'text'],
            ['name' => 'website', 'group' => 'Kontak', 'label' => 'Website', 'type' => 'text'],
            ['name' => 'tracking_url', 'group' => 'Pelacakan & pembayaran', 'label' => 'URL Pelacakan', 'type' => 'text', 'full' => true, 'hint' => 'Alamat halaman lacak resmi ekspedisi. Bila alamatnya menerima nomor resi, tulis {resi} di tempatnya, mis. https://situs-ekspedisi/track?resi={resi}. Bila halamannya hanya punya kolom isian (mis. https://tiki.id/id/track), tulis alamatnya saja: No. Resi akan disalin otomatis saat tombol Lacak diklik, tinggal ditempel (Ctrl+V).'],
            ['name' => 'currency_id', 'group' => 'Pelacakan & pembayaran', 'label' => 'Mata Uang', 'type' => 'select', 'options' => Currency::active()->pluck('code', 'id')->all()],
            ['name' => 'payment_method', 'group' => 'Pelacakan & pembayaran', 'label' => 'Cara Bayar', 'type' => 'select', 'options' => collect(PaymentMethod::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(), 'required' => true],
            ['name' => 'is_active', 'group' => 'Status', 'label' => 'Aktif', 'type' => 'checkbox'],
        ];
    }

    protected function rules(?int $id): array
    {
        return [
            'code' => ['required', 'max:10', Rule::unique('expeditions', 'code')->ignore($id)],
            'account_no' => ['nullable', 'max:255'],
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
            'tracking_url' => ['nullable', 'max:500', 'regex:~^https?://\S+$~i'],
            'currency_id' => ['nullable', 'exists:currencies,id'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }
}
