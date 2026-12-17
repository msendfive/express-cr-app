<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Setting};
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    private const PAPERS = ['A4', 'A5', 'Letter', 'Legal'];

    private function allow(string $permission): void
    {
        abort_unless(auth()->user()->can($permission), 403);
    }

    public function general()
    {
        $this->allow('settings.manage');

        return view('settings.general', [
            'origin_code' => Setting::get('origin_code', ''), 'default_paper' => Setting::get('default_paper', 'A4'), 'papers' => self::PAPERS,
        ]);
    }

    public function updateGeneral(Request $request)
    {
        $this->allow('settings.manage');
        $data = $request->validate([
            'origin_code' => ['required', 'alpha_num', 'max:10'],
            'default_paper' => ['required', 'in:'.implode(',', self::PAPERS)],
        ]);

        Setting::set('origin_code', strtoupper($data['origin_code']));
        Setting::set('default_paper', $data['default_paper']);
        ActivityLog::record(null, 'settings_updated', 'Pengaturan diubah', $data);

        return redirect()->route('settings.general')->with('ok', 'Pengaturan disimpan.');
    }
}
