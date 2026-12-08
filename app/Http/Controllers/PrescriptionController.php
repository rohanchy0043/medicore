<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\Prescription;
use App\Models\Medicine;
use App\Models\User;
use App\Services\AuditLogger;
use App\Notifications\PrescriptionReadyNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'pharmacist']), 403);
        $query = Prescription::with(['patient', 'doctor.user', 'items.medicine'])->latest();
        if ($request->user()->hasRole('doctor')) { $query->where('doctor_id', $request->user()->doctor()->value('id')); }
        if ($request->user()->hasRole('pharmacist')) { $query->where('status', 'pending'); }
        return view('prescriptions.index', ['prescriptions' => $query->paginate(20)]);
    }

    public function create(Consultation $consultation): View
    {
        $this->authorize('view', $consultation);
        return view('prescriptions.form', ['consultation' => $consultation->load('patient'), 'medicines' => Medicine::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, Consultation $consultation, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('view', $consultation);
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'], 'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'], 'items.*.dosage' => ['required', 'string', 'max:120'],
            'items.*.frequency' => ['required', 'string', 'max:120'], 'items.*.duration_days' => ['required', 'integer', 'between:1,365'],
            'items.*.quantity' => ['required', 'integer', 'between:1,10000'], 'items.*.instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        $prescription = DB::transaction(function () use ($consultation, $data) {
            $prescription = $consultation->prescriptions()->create(['patient_id' => $consultation->patient_id, 'doctor_id' => $consultation->doctor_id, 'notes' => $data['notes'] ?? null]);
            $prescription->items()->createMany($data['items']);
            return $prescription;
        });
        User::whereHas('role', fn ($q) => $q->where('name', 'pharmacist'))->get()->each->notify(new PrescriptionReadyNotification($prescription));
        $audit->log($request, 'prescription.created', $prescription);
        return redirect()->route('prescriptions.show', $prescription)->with('success', 'Prescription saved.');
    }

    public function show(Request $request, Prescription $prescription): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'pharmacist']), 403);
        if ($request->user()->hasRole('doctor')) { abort_unless($prescription->doctor?->user_id === $request->user()->id, 403); }
        return view('prescriptions.show', ['prescription' => $prescription->load('patient', 'doctor.user', 'items.medicine', 'consultation')]);
    }

    public function pdf(Request $request, Prescription $prescription)
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'pharmacist']), 403);
        if ($request->user()->hasRole('doctor')) { abort_unless($prescription->doctor?->user_id === $request->user()->id, 403); }
        $prescription->load('patient', 'doctor.user', 'items.medicine');
        return Pdf::loadView('prescriptions.pdf', compact('prescription'))->download('prescription-'.$prescription->id.'.pdf');
    }
}
