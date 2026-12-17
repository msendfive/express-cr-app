<?php

namespace App\Http\Controllers;

use App\Enums\{DeliveryMode, ShipmentStatus};
use App\Models\{InvoiceConfirmation, Shipment};

class DashboardController extends Controller
{
    public function __invoke()
    {
        abort_unless(auth()->user()->can('dashboard.view'), 403);

        $range = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
        $monthQuery = fn () => Shipment::whereBetween('transaction_date', $range);

        $monthTotal = $monthQuery()->count();
        $confirmedMonth = $monthQuery()->where('status', ShipmentStatus::Confirmed->value)->count();
        // Kiriman antar langsung tidak punya tagihan ekspedisi, jadi tidak ikut hitungan konfirmasi.
        $confirmableMonth = $monthQuery()->where('delivery_mode', '!=', DeliveryMode::Direct->value)->count();

        $perExpedition = Shipment::selectRaw('expedition_id, count(*) as total')
            ->whereBetween('transaction_date', $range)
            ->groupBy('expedition_id')->with('expedition')->orderByDesc('total')->limit(5)->get();

        $activities = collect()
            ->merge(Shipment::latest('id')->limit(4)->get()->map(fn ($s) => [
                'icon' => 'package',
                'title' => 'Pengiriman baru dibuat',
                'desc' => $s->transaction_no.' · '.$s->recipient_name,
                'pill' => $s->status->label(),
                'class' => $s->status === ShipmentStatus::Draft ? 'wait' : 'success',
                'at' => $s->created_at,
            ]))
            ->merge(InvoiceConfirmation::with('expedition')->latest('id')->limit(3)->get()->map(fn ($c) => [
                'icon' => 'receipt',
                'title' => 'Konfirmasi tagihan diposting',
                'desc' => $c->confirmation_no.' · '.($c->expedition?->name ?? '-'),
                'pill' => 'Diposting',
                'class' => 'success',
                'at' => $c->created_at,
            ]))
            ->sortByDesc('at')->take(4)->values();

        return view('dashboard', [
            'today' => Shipment::whereDate('transaction_date', today())->count(),
            'month' => $monthTotal,
            'unconfirmed' => Shipment::where('status', '!=', ShipmentStatus::Confirmed->value)
                ->where('delivery_mode', '!=', DeliveryMode::Direct->value)->count(),
            'weight' => $monthQuery()->sum('weight_kg'),
            'confirmedMonth' => $confirmedMonth,
            'confirmableMonth' => $confirmableMonth,
            'perExpedition' => $perExpedition,
            'activities' => $activities,
            'latest' => Shipment::with(['expedition', 'contact'])->latest('id')->limit(5)->get(),
        ]);
    }
}
