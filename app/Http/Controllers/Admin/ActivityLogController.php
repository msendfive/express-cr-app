<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, User};
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('logs.view'), 403);

        $f = [
            'date_from' => $request->query('date_from', now()->subDays(7)->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'user_id' => $request->query('user_id'),
            'event' => $request->query('event'),
            'q' => $request->query('q'),
        ];

        $logs = ActivityLog::with('user')
            ->whereDate('created_at', '>=', $f['date_from'])->whereDate('created_at', '<=', $f['date_to'])
            ->when($f['user_id'], fn ($q, $v) => $q->where('user_id', $v))
            ->when($f['event'], fn ($q, $v) => $q->where('event', $v))
            ->when($f['q'], fn ($q, $v) => $q->where(fn ($w) => $w->whereLike('description', "%{$v}%")->orWhereLike('subject_label', "%{$v}%")))
            ->latest('id')->paginate(20)->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs, 'f' => $f, 'users' => User::orderBy('name')->pluck('name', 'id'), 'events' => ActivityLog::EVENTS,
        ]);
    }
}
