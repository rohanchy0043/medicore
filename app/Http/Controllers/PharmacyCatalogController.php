<?php

namespace App\Http\Controllers;

use App\Models\MedicineCategory;
use App\Models\Supplier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PharmacyCatalogController extends Controller
{
    private function admin(): void { abort_unless(request()->user()->hasRole('super_admin'), 403); }
    public function category(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $data = $request->validate(['name' => ['required','string','max:120','unique:medicine_categories,name'], 'description' => ['nullable','string','max:1000']]);
        $category = MedicineCategory::create($data); $audit->log($request, 'medicine_category.created', $category); return back()->with('success','Medicine category created.');
    }
    public function updateCategory(Request $request, MedicineCategory $category, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $data = $request->validate(['name' => ['required','string','max:120','unique:medicine_categories,name,'.$category->id], 'description' => ['nullable','string','max:1000']]);
        $category->update($data); $audit->log($request, 'medicine_category.updated', $category); return back()->with('success','Medicine category updated.');
    }
    public function destroyCategory(Request $request, MedicineCategory $category, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $audit->log($request,'medicine_category.deleted',$category); $category->delete(); return back()->with('success','Medicine category removed.');
    }
    public function supplier(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $data = $request->validate(['name' => ['required','string','max:160'], 'contact_name' => ['nullable','string','max:120'], 'phone' => ['nullable','string','max:40'], 'email' => ['nullable','email','max:255'], 'address' => ['nullable','string','max:1000']]);
        $supplier = Supplier::create($data); $audit->log($request, 'supplier.created', $supplier); return back()->with('success','Supplier added.');
    }
    public function updateSupplier(Request $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $data = $request->validate(['name' => ['required','string','max:160'], 'contact_name' => ['nullable','string','max:120'], 'phone' => ['nullable','string','max:40'], 'email' => ['nullable','email','max:255'], 'address' => ['nullable','string','max:1000']]);
        $supplier->update($data); $audit->log($request, 'supplier.updated', $supplier); return back()->with('success','Supplier updated.');
    }
    public function destroySupplier(Request $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $audit->log($request,'supplier.deleted',$supplier); $supplier->delete(); return back()->with('success','Supplier removed.');
    }
}
