<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public const GROUPS = [
        'general' => ['Genel', 'Platform adı, logo ve slogan', 'settings'],
        'company' => ['İletişim bilgileri', 'Açılış sayfası, e-postalar ve PDF raporlarda görünür', 'building'],
        'system' => ['Sistem', 'PDF ve doğrulama ayarları', 'server-cog'],
    ];

    public function index()
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.index', [
            'settings' => $settings,
            'groups' => self::GROUPS,
        ]);
    }

    public function update(Request $request)
    {
        $settings = Setting::all()->keyBy('key');

        $rules = $settings->mapWithKeys(fn (Setting $s) => [
            $s->key => match ($s->type) {
                'image' => ['nullable', 'image', 'max:2048'],
                'email' => ['nullable', 'email', 'max:255'],
                'url' => ['nullable', 'url', 'max:255'],
                default => ['nullable', 'string', 'max:5000'],
            },
        ])->all();

        $request->validate($rules);

        foreach ($settings as $key => $setting) {
            if ($setting->type === 'image') {
                if (! $request->hasFile($key)) {
                    continue;
                }
                if ($setting->value && Storage::disk('public')->exists($setting->value)) {
                    Storage::disk('public')->delete($setting->value);
                }
                Setting::set($key, $request->file($key)->store('logos', 'public'));

                continue;
            }

            if ($request->has($key)) {
                Setting::set($key, $request->input($key));
            }
        }

        Setting::clearCache();

        Activity::log('settings.updated', 'Sistem ayarları güncellendi');

        return redirect()->route('admin.settings.index')->with('success', 'Ayarlar güncellendi.');
    }
}
