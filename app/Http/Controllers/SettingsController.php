<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\SchoolSetting;
use App\Services\Audit;
use App\Services\PrivateFiles;
use Illuminate\Support\Facades\DB;
use Throwable;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('administration.settings', ['settings' => SchoolSetting::pluck('value', 'key')]);
    }

    public function update(SettingsRequest $request)
    {
        $data = $request->safe()->except('letterhead');
        $path = $request->file('letterhead') ? PrivateFiles::store($request->file('letterhead'), 'letterheads') : null;
        if ($path) {
            $data['letterhead_path'] = $path;
        }
        try {
            $old = DB::transaction(function () use ($data, $path) {
                $old = $path ? SchoolSetting::where('key', 'letterhead_path')->lockForUpdate()->value('value') : null;
                foreach ($data as $key => $value) {
                    SchoolSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                }
                Audit::record('settings.updated', null, ['keys' => array_keys($data)]);

                return $old;
            });
        } catch (Throwable $e) {
            PrivateFiles::discard([$path]);
            throw $e;
        }
        PrivateFiles::discard([$old]);

        return back()->with('status', 'Pengaturan sekolah tersimpan.');
    }
}
