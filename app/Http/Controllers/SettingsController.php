<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\SchoolSetting;
use App\Services\Audit;
use App\Services\Letterhead;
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
        $path = $request->file('letterhead') ? Letterhead::store($request->file('letterhead')) : null;
        if ($path) {
            $data['letterhead_path'] = $path;
        }
        try {
            DB::transaction(function () use ($data) {
                foreach ($data as $key => $value) {
                    SchoolSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                }
                Audit::record('settings.updated', null, ['keys' => array_keys($data)]);
            });
        } catch (Throwable $e) {
            PrivateFiles::discard([$path]);
            throw $e;
        }

        PrivateFiles::afterSave([$path]);

        return back()->with('status', 'Pengaturan sekolah tersimpan.');
    }
}
