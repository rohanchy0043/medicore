<?php

namespace App\Http\Controllers;

use App\Models\ClinicSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        return view('settings.edit', ['settings' => ClinicSetting::all()->pluck('value', 'key')]);
    }
    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $data = $request->validate(['clinic_name' => ['required', 'string', 'max:160'], 'address' => ['nullable', 'string', 'max:1000'], 'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'], 'currency' => ['required', 'string', 'size:3'], 'tax_percent' => ['required', 'numeric', 'between:0,100'], 'appointment_duration' => ['required', 'integer', 'between:10,120'], 'invoice_prefix' => ['required', 'string', 'max:12'], 'working_hours' => ['nullable', 'string', 'max:2000'], 'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        if ($request->hasFile('logo')) { $data['logo'] = $request->file('logo')->store('clinic', 'public'); }
        foreach ($data as $key => $value) {
            if ($key === 'logo') { continue; }
            ClinicSetting::updateOrCreate(['key' => $key], ['value' => is_string($value) ? $value : (string) $value]);
        }
        if (isset($data['logo'])) { ClinicSetting::updateOrCreate(['key' => 'logo'], ['value' => $data['logo']]); }
        $audit->log($request, 'clinic.settings_updated');
        return back()->with('success', 'Clinic settings saved.');
    }
}
