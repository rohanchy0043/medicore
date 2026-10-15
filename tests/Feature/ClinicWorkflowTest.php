<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicSetting;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClinicWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private array $roles;
    private User $admin;
    private User $doctorUser;
    private User $otherDoctorUser;
    private User $receptionist;
    private User $pharmacist;
    private Doctor $doctor;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        foreach (['super_admin', 'doctor', 'receptionist', 'pharmacist'] as $name) {
            $this->roles[$name] = Role::create(['name' => $name, 'label' => ucwords(str_replace('_', ' ', $name))]);
        }
        $permissionNames = ['patients.view', 'patients.manage', 'appointments.manage', 'consultations.manage', 'pharmacy.manage', 'billing.manage', 'reports.view', 'settings.manage'];
        $permissions = collect($permissionNames)->mapWithKeys(fn (string $name) => [$name => Permission::create(['name' => $name, 'label' => ucwords(str_replace('.', ' ', $name))])]);
        foreach ([
            'doctor' => ['patients.view', 'appointments.manage', 'consultations.manage'],
            'receptionist' => ['patients.view', 'patients.manage', 'appointments.manage', 'billing.manage'],
            'pharmacist' => ['pharmacy.manage', 'billing.manage'],
        ] as $role => $abilities) {
            $this->roles[$role]->permissions()->sync($permissions->only($abilities)->pluck('id'));
        }
        $this->admin = User::factory()->create(['role_id' => $this->roles['super_admin']->id]);
        $this->doctorUser = User::factory()->create(['role_id' => $this->roles['doctor']->id]);
        $this->otherDoctorUser = User::factory()->create(['role_id' => $this->roles['doctor']->id]);
        $this->receptionist = User::factory()->create(['role_id' => $this->roles['receptionist']->id]);
        $this->pharmacist = User::factory()->create(['role_id' => $this->roles['pharmacist']->id]);
        $this->doctor = Doctor::create(['user_id' => $this->doctorUser->id, 'consultation_fee' => 100, 'is_active' => true]);
        Doctor::create(['user_id' => $this->otherDoctorUser->id, 'consultation_fee' => 100, 'is_active' => true]);
        $this->patient = Patient::factory()->create();
        ClinicSetting::create(['key' => 'tax_percent', 'value' => '10']);
        ClinicSetting::create(['key' => 'currency', 'value' => 'NPR']);
    }

    public function test_login_and_dashboard_use_an_active_assigned_role(): void
    {
        $this->post(route('login.store'), ['email' => $this->receptionist->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Today');
        $inactive = User::factory()->create(['role_id' => $this->roles['receptionist']->id, 'is_active' => false]);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_api_login_returns_a_sanctum_token_for_authorized_staff(): void
    {
        $response = $this->postJson('/api/auth/login', ['email' => $this->receptionist->email, 'password' => 'password', 'device_name' => 'test-client']);
        $response->assertOk()->assertJsonPath('data.user.role', 'receptionist');
        $token = $response->json('data.token');
        $tokenId = explode('|', $token, 2)[0];
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $this->receptionist->id);
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/auth/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_administrator_screens_render_with_empty_and_seedless_data(): void
    {
        $this->actingAs($this->admin);
        foreach ([
            route('patients.index'), route('patients.show', $this->patient), route('doctors.index'), route('doctors.create'),
            route('appointments.index'), route('appointments.create'), route('prescriptions.index'), route('pharmacy.index'),
            route('pharmacy.receive.create'), route('billing.index'), route('billing.create'), route('reports.index'),
            route('settings.edit'), route('staff.index'), route('staff.create'), route('profile.edit'), route('notifications.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('reports.pdf'))->assertOk();
    }

    public function test_receptionist_can_register_patient_and_pharmacist_cannot_read_patient_records(): void
    {
        $response = $this->actingAs($this->receptionist)->post(route('patients.store'), ['first_name' => 'Taylor', 'last_name' => 'Example', 'phone' => '+977-9800000100', 'gender' => 'Prefer not to say']);
        $response->assertRedirect();
        $patient = Patient::where('phone', '+977-9800000100')->firstOrFail();
        $this->assertStringStartsWith('PT-', $patient->patient_number);
        $this->actingAs($this->pharmacist)->get(route('patients.show', $patient))->assertForbidden();
    }

    public function test_booking_rejects_double_bookings_and_out_of_schedule_slots(): void
    {
        $date = now()->addWeeks(2)->startOfDay();
        while ($date->isWeekend()) { $date->addDay(); }
        DoctorSchedule::create(['doctor_id' => $this->doctor->id, 'weekday' => $date->isoWeekday(), 'starts_at' => '09:00:00', 'ends_at' => '17:00:00', 'slot_minutes' => 30, 'is_available' => true]);
        $booking = ['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'starts_at' => $date->copy()->setTime(10, 0)->format('Y-m-d\TH:i'), 'reason' => 'Review'];
        $this->actingAs($this->receptionist)->post(route('appointments.store'), $booking)->assertRedirect();
        $this->post(route('appointments.store'), $booking)->assertSessionHasErrors('starts_at');
        $booking['starts_at'] = $date->copy()->setTime(18, 0)->format('Y-m-d\TH:i');
        $this->post(route('appointments.store'), $booking)->assertSessionHasErrors('starts_at');
        $this->assertSame(1, Appointment::count());
    }

    public function test_only_assigned_doctor_can_create_consultation_and_prescription(): void
    {
        $appointment = Appointment::create(['reference' => 'APT-TEST0001', 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'created_by' => $this->receptionist->id, 'starts_at' => now()->subHour(), 'ends_at' => now()->subMinutes(30), 'status' => 'checked_in']);
        $this->actingAs($this->otherDoctorUser)->post(route('consultations.store', $appointment), ['diagnosis' => 'Routine review'])->assertForbidden();
        $this->actingAs($this->doctorUser)->post(route('consultations.store', $appointment), ['symptoms' => 'Cough', 'diagnosis' => 'Viral upper respiratory infection', 'treatment_plan' => 'Rest and fluids'])->assertRedirect();
        $consultation = Consultation::firstOrFail();
        $medicine = Medicine::create(['name' => 'Paracetamol 500 mg', 'sku' => 'TEST-PARA', 'unit' => 'tablet', 'reorder_level' => 5]);
        $this->post(route('prescriptions.store', $consultation), ['items' => [['medicine_id' => $medicine->id, 'dosage' => '1 tablet', 'frequency' => 'Every 8 hours', 'duration_days' => 3, 'quantity' => 9]]])->assertRedirect();
        $this->assertDatabaseHas('prescriptions', ['consultation_id' => $consultation->id, 'patient_id' => $this->patient->id]);
        $this->assertDatabaseHas('prescription_items', ['medicine_id' => $medicine->id, 'quantity' => 9]);
    }

    public function test_invoice_totals_are_server_calculated_and_payments_cannot_overpay(): void
    {
        $date = now()->subDay();
        $appointment = Appointment::create(['reference' => 'APT-TEST0002', 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'created_by' => $this->receptionist->id, 'starts_at' => $date, 'ends_at' => $date->copy()->addMinutes(30), 'status' => 'completed']);
        Consultation::create(['appointment_id' => $appointment->id, 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'diagnosis' => 'Test diagnosis']);
        $medicine = Medicine::create(['name' => 'Test medicine', 'sku' => 'TEST-MED', 'unit' => 'unit', 'reorder_level' => 5]);
        MedicineBatch::create(['medicine_id' => $medicine->id, 'batch_number' => 'BATCH-TEST-1', 'expires_on' => today()->addYear(), 'quantity' => 20, 'purchase_price' => 1, 'selling_price' => 5]);
        $this->actingAs($this->receptionist)->post(route('billing.store'), ['appointment_id' => $appointment->id, 'discount' => 0, 'medicines' => [['medicine_id' => $medicine->id, 'quantity' => 2]], 'subtotal' => 1, 'total' => 1])->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertSame('121.00', $invoice->total);
        $this->post(route('billing.payment', $invoice), ['amount' => 60, 'method' => 'cash'])->assertRedirect();
        $this->post(route('billing.payment', $invoice), ['amount' => 62, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->assertSame('60.00', $invoice->fresh()->paid_total);
        $payment = Payment::where('type', 'payment')->firstOrFail();
        $this->actingAs($this->admin)->post(route('billing.refund', [$invoice, $payment]), ['amount' => 10, 'notes' => 'Customer refund'])->assertRedirect();
        $this->assertSame('50.00', $invoice->fresh()->paid_total);
        $this->assertDatabaseHas('payments', ['type' => 'refund', 'reference' => $payment->receipt_number, 'amount' => 10]);
    }

    public function test_pharmacy_dispensing_deducts_unexpired_stock_and_records_movements(): void
    {
        $appointment = Appointment::create(['reference' => 'APT-TEST0003', 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addMinutes(30), 'status' => 'completed']);
        $consultation = Consultation::create(['appointment_id' => $appointment->id, 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'diagnosis' => 'Test diagnosis']);
        $medicine = Medicine::create(['name' => 'Stock medicine', 'sku' => 'TEST-STOCK', 'unit' => 'tablet', 'reorder_level' => 2]);
        $batch = MedicineBatch::create(['medicine_id' => $medicine->id, 'batch_number' => 'BATCH-STOCK-1', 'expires_on' => today()->addYear(), 'quantity' => 10, 'purchase_price' => 1, 'selling_price' => 2]);
        $prescription = Prescription::create(['consultation_id' => $consultation->id, 'patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'status' => 'pending']);
        $prescription->items()->create(['medicine_id' => $medicine->id, 'dosage' => '1 tablet', 'frequency' => 'Daily', 'duration_days' => 4, 'quantity' => 4]);
        $this->actingAs($this->pharmacist)->post(route('pharmacy.dispense', $prescription))->assertRedirect();
        $this->assertSame(6, $batch->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['medicine_id' => $medicine->id, 'batch_id' => $batch->id, 'quantity' => -4, 'type' => 'dispense']);
        $this->assertSame('dispensed', $prescription->fresh()->status);
    }
}
