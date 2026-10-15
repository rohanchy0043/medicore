<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\PharmacyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PharmacyController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        $medicines = Medicine::with(['category', 'batches' => fn ($q) => $q->orderBy('expires_on')])->orderBy('name')->paginate(20);
        return view('pharmacy.index', ['medicines' => $medicines, 'categories' => MedicineCategory::orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get(), 'expiredBatches' => MedicineBatch::with('medicine')->whereDate('expires_on', '<', today())->where('quantity', '>', 0)->orderBy('expires_on')->limit(25)->get()]);
    }
    public function create(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        return view('pharmacy.form', ['medicine' => new Medicine(), 'categories' => MedicineCategory::orderBy('name')->get()]);
    }
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'brand' => ['nullable', 'string', 'max:160'], 'generic_name' => ['nullable', 'string', 'max:160'], 'manufacturer' => ['nullable', 'string', 'max:160'], 'category_id' => ['nullable', 'exists:medicine_categories,id'], 'sku' => ['nullable', 'string', 'max:100', 'unique:medicines,sku'], 'unit' => ['required', 'string', 'max:40'], 'reorder_level' => ['required', 'integer', 'min:0', 'max:100000']]);
        $data['sku'] = $data['sku'] ?: 'MED-'.strtoupper(Str::random(8));
        $medicine = Medicine::create($data); $audit->log($request, 'medicine.created', $medicine);
        return redirect()->route('pharmacy.index')->with('success', 'Medicine created.');
    }
    public function edit(Request $request, Medicine $medicine): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        return view('pharmacy.form', ['medicine' => $medicine, 'categories' => MedicineCategory::orderBy('name')->get()]);
    }
    public function update(Request $request, Medicine $medicine, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'brand' => ['nullable', 'string', 'max:160'], 'generic_name' => ['nullable', 'string', 'max:160'], 'manufacturer' => ['nullable', 'string', 'max:160'], 'category_id' => ['nullable', 'exists:medicine_categories,id'], 'sku' => ['required', 'string', 'max:100', 'unique:medicines,sku,'.$medicine->id], 'unit' => ['required', 'string', 'max:40'], 'reorder_level' => ['required', 'integer', 'min:0', 'max:100000'], 'is_active' => ['sometimes', 'boolean']]);
        $medicine->update($data); $audit->log($request, 'medicine.updated', $medicine);
        return redirect()->route('pharmacy.index')->with('success', 'Medicine updated.');
    }
    public function receiveForm(Request $request): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        return view('pharmacy.receive', ['medicines' => Medicine::where('is_active', true)->orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get()]);
    }
    public function receive(Request $request, PharmacyService $service, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        $data = $request->validate(['medicine_id' => ['required', 'exists:medicines,id'], 'supplier_id' => ['nullable', 'exists:suppliers,id'], 'batch_number' => ['required', 'string', 'max:120'], 'expires_on' => ['required', 'date', 'after:today'], 'quantity' => ['required', 'integer', 'min:1', 'max:1000000'], 'purchase_price' => ['required', 'numeric', 'min:0'], 'selling_price' => ['required', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $service->receiveStock($data, $request->user()); $audit->log($request, 'medicine.stock_received', null, ['medicine_id' => $data['medicine_id'], 'batch_number' => $data['batch_number'], 'quantity' => $data['quantity']]);
        return redirect()->route('pharmacy.index')->with('success', 'Stock received and movement recorded.');
    }
    public function adjustmentForm(Request $request): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        return view('pharmacy.adjust', ['batches' => MedicineBatch::with('medicine')->where('quantity', '>', 0)->orderBy('medicine_id')->orderBy('expires_on')->get()]);
    }
    public function adjustment(Request $request, PharmacyService $service, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        $data = $request->validate(['medicine_id' => ['required', 'exists:medicines,id'], 'batch_id' => ['required', 'exists:medicine_batches,id'], 'quantity' => ['required', 'integer', 'between:-1000000,1000000','not_in:0'], 'notes' => ['required','string','max:1000']]);
        $service->adjustStock($data, $request->user()); $audit->log($request, 'medicine.stock_adjusted', null, $data);
        return redirect()->route('pharmacy.index')->with('success', 'Stock adjustment and movement recorded.');
    }
    public function dispense(Request $request, Prescription $prescription, PharmacyService $service, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        $service->dispense($prescription, $request->user()); $audit->log($request, 'prescription.dispensed', $prescription);
        return back()->with('success', 'Prescription dispensed and stock updated.');
    }
    public function batches(Request $request, Medicine $medicine): View
    {
        abort_unless($request->user()->hasRole(['super_admin', 'pharmacist']), 403);
        return view('pharmacy.batches', ['medicine' => $medicine, 'batches' => MedicineBatch::with('supplier')->where('medicine_id', $medicine->id)->orderBy('expires_on')->paginate(30)]);
    }
}
