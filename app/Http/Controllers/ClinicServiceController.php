<?php

namespace App\Http\Controllers;

use App\Models\ClinicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClinicServiceController extends Controller
{
    private function admin(Request $request): void { abort_unless($request->user()->hasRole('super_admin'), 403); }

    public function index(Request $request): View
    {
        $this->admin($request);
        return view('settings.services', ['services' => ClinicService::orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:160', 'unique:clinic_services,name'], 'price' => ['required', 'numeric', 'min:0', 'max:99999999']]);
        ClinicService::create($data);
        return back()->with('success', 'Clinic service added.');
    }

    public function update(Request $request, ClinicService $clinicService): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:160', 'unique:clinic_services,name,'.$clinicService->id], 'price' => ['required', 'numeric', 'min:0', 'max:99999999'], 'is_active' => ['sometimes', 'boolean']]);
        $clinicService->update([...$data, 'is_active' => $request->boolean('is_active')]);
        return back()->with('success', 'Clinic service updated.');
    }
}
