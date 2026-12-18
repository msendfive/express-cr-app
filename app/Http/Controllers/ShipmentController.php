<?php

namespace App\Http\Controllers;

use App\Enums\{DeliveryMode, ItemType, PaymentMethod, ServiceType, ShipmentStatus};
use App\Http\Requests\ShipmentRequest;
use App\Models\{CompanyProfile, Contact, Expedition, Sender, Shipment};
use App\Services\TransactionNumberGenerator;
use App\Support\{PdfRenderer, SpreadsheetExporter, TableSort};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipmentController extends Controller
{
    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from', now()->startOfMonth()->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'expedition_id' => $request->query('expedition_id'),
            'sender_id' => $request->query('sender_id'),
            'company_id' => $request->query('company_id'),
            'service_type' => $request->query('service_type'),
            'status' => $request->query('status'),
            'q' => $request->query('q'),
        ];
    }

    /** Daftar + rekap + ekspor (?export=xlsx|pdf) dalam satu halaman; ekspor mengikuti filter aktif. */
    public function index(Request $request)
    {
        abort_unless($request->user()->can('shipments.view'), 403);

        $filters = $this->filters($request);
        $export = $request->query('export');

        if (in_array($export, ['xlsx', 'pdf'], true)) {
            abort_unless($request->user()->can('shipments.export'), 403);

            return $this->export($export, $filters);
        }

        $sort = TableSort::from($request, $this->sortColumns());

        return view('shipments.index', [
            'filters' => $filters,
            'sort' => $sort,
            'shipments' => $sort->apply(
                Shipment::with(['sender.company', 'expedition'])->filter($filters),
                fn ($q) => $q->orderByDesc('transaction_date')->orderByDesc('id')
            )->paginate(15)->withQueryString(),
            'totals' => Shipment::filter($filters)
                ->selectRaw('count(*) as c, coalesce(sum(quantity),0) as q, coalesce(sum(weight_kg),0) as w')->first(),
            'expeditions' => Expedition::orderBy('name')->pluck('name', 'id'),
            'senders' => Sender::orderBy('name')->pluck('name', 'id'),
            'companies' => $this->companyOptions(),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    /**
     * Kolom daftar yang bisa diurutkan: kunci di URL (?sort=) => aturan urut.
     * Urutannya mengikuti isi sel yang tampil (mis. Ekspedisi "Antar Langsung", Status menurut labelnya).
     */
    private function sortColumns(): array
    {
        return [
            'date' => TableSort::column('transaction_date', then: 'id'),
            'no' => TableSort::text('transaction_no'),
            'sender' => TableSort::through('sender_id', 'senders', 'name'),
            'company' => TableSort::custom(fn ($q, $w) => sprintf(
                '(select case when %s then %s else (select %s from %s where %s = %s) end from %s where %s = %s)',
                $w('senders.is_personal'), TableSort::literal(Shipment::PERSONAL_LABEL),
                $w('company_profiles.name'), $w('company_profiles'), $w('company_profiles.id'), $w('senders.company_id'),
                $w('senders'), $w('senders.id'), $w('shipments.sender_id')
            )),
            'recipient' => TableSort::text('recipient_name'),
            'expedition' => TableSort::custom(fn ($q, $w) => sprintf(
                'case when %s = %s then %s else (select %s from %s where %s = %s) end',
                $w('shipments.delivery_mode'), TableSort::literal(DeliveryMode::Direct->value), TableSort::literal(Shipment::DIRECT_LABEL),
                $w('expeditions.name'), $w('expeditions'), $w('expeditions.id'), $w('shipments.expedition_id')
            )),
            'tracking' => TableSort::text('tracking_no'),
            'status' => TableSort::labels('status', ShipmentStatus::cases()),
        ];
    }

    private function export(string $type, array $filters)
    {
        // Ekspor diurutkan dari yang terlama (urutan laporan), berbeda dari tampilan layar.
        $query = Shipment::with(['sender.company', 'expedition'])->filter($filters)
            ->orderBy('transaction_date')->orderBy('id');
        $stamp = now()->format('Ymd-His');

        if ($type === 'xlsx') {
            return SpreadsheetExporter::download(
                "laporan-pengiriman-{$stamp}.xlsx", 'Pengiriman',
                ['Tanggal', 'No. Transaksi', 'Pengirim', 'Penerima', 'Ekspedisi', 'No. Resi', 'Layanan', 'Cara Bayar', 'Jenis', 'Jumlah', 'Berat (KG)', 'Status', 'Perusahaan'],
                (function () use ($query) {
                    foreach ((clone $query)->lazy(500) as $s) {
                        yield $this->exportRow($s);
                    }
                })()
            );
        }

        $totals = Shipment::filter($filters)
            ->selectRaw('count(*) as c, coalesce(sum(quantity),0) as q, coalesce(sum(weight_kg),0) as w')->first();

        return PdfRenderer::download('reports.pdf.shipments', [
            'rows' => $query->get(), 'totals' => $totals, 'f' => $filters,
            'company' => $this->reportCompany($filters),
        ], "laporan-pengiriman-{$stamp}.pdf");
    }

    private function exportRow(Shipment $s): array
    {
        return [
            $s->transaction_date->format('d/m/Y'), $s->transaction_no, (string) $s->sender?->name,
            $s->recipient_name, (string) $s->carrierName(), (string) $s->tracking_no,
            $s->service_type->label(), $s->payment_method->label(), $s->item_type->label(),
            (int) $s->quantity, (float) $s->weight_kg, $s->status->label(), (string) $s->companyLabel(),
        ];
    }

    /** Pilihan filter perusahaan; "Pribadi" muncul bila ada pengirim pribadi. */
    private function companyOptions()
    {
        $options = CompanyProfile::orderBy('name')->pluck('name', 'id');

        return Sender::where('is_personal', true)->exists()
            ? $options->put(Shipment::PERSONAL_LABEL_KEY, Shipment::PERSONAL_LABEL)
            : $options;
    }

    /** Nama di judul laporan: perusahaan yang difilter, atau induk bila semua perusahaan. */
    private function reportCompany(array $filters): ?string
    {
        if ($filters['company_id'] === Shipment::PERSONAL_LABEL_KEY) {
            return Shipment::PERSONAL_LABEL;
        }

        $name = $filters['company_id'] ? CompanyProfile::whereKey($filters['company_id'])->value('name') : null;

        return $name ?? CompanyProfile::induk()?->name;
    }

    private function formData(?Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'contacts' => Contact::active()->orderBy('name')->get(),
            'senders' => Sender::active()->with('company')->orderBy('name')->get(),
            'expeditions' => Expedition::active()->orderBy('name')->get(),
            'serviceTypes' => ServiceType::cases(),
            'deliveryModes' => DeliveryMode::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'itemTypes' => ItemType::cases(),
        ];
    }

    public function show(Shipment $shipment)
    {
        abort_unless(auth()->user()->can('shipments.view'), 403);

        return view('shipments.show', [
            'shipment' => $shipment->load(['sender.company', 'expedition', 'contact', 'invoiceItem.confirmation']),
            'printLogs' => $shipment->printLogs()->with('printer')->latest('printed_at')->latest('id')->limit(10)->get(),
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('shipments.create'), 403);

        return view('shipments.form', $this->formData(null));
    }

    public function store(ShipmentRequest $request, TransactionNumberGenerator $gen)
    {
        $shipment = DB::transaction(function () use ($request, $gen) {
            $shipment = new Shipment($request->validated());
            $shipment->transaction_no = $gen->next('EXP', now()); // diisi langsung: kolom ini ada di $guarded
            $shipment->save();

            return $shipment;
        });

        // Setelah tersimpan, buka halaman detail: tombol Formulir/Label/Amplop ada di sana.
        // Pengguna tanpa izin "lihat" kembali ke daftar.
        $target = $request->user()->can('shipments.view')
            ? route('shipments.show', $shipment)
            : route('shipments.index');

        return redirect($target)->with('ok', "Pengiriman {$shipment->transaction_no} tersimpan.");
    }

    public function edit(Shipment $shipment)
    {
        abort_unless(auth()->user()->can('shipments.update'), 403);

        if ($shipment->isLocked()) {
            return redirect()->route('shipments.index')->withErrors(['lock' => 'Kiriman sudah dikonfirmasi tagihan dan tidak bisa diubah.']);
        }

        return view('shipments.form', $this->formData($shipment));
    }

    public function update(ShipmentRequest $request, Shipment $shipment)
    {
        abort_if($shipment->isLocked(), 422, 'Kiriman sudah dikonfirmasi.');
        $shipment->update($request->validated());

        return redirect()->route('shipments.index')->with('ok', 'Pengiriman diperbarui.');
    }

    public function destroy(Shipment $shipment)
    {
        abort_unless(auth()->user()->can('shipments.delete'), 403);

        if ($shipment->isLocked()) {
            return back()->withErrors(['lock' => 'Kiriman sudah dikonfirmasi. Batalkan konfirmasi tagihan terlebih dahulu.']);
        }

        $shipment->delete();

        return back()->with('ok', 'Pengiriman dihapus.');
    }
}
