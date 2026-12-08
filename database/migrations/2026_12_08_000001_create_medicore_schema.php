<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->string('label'); $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->string('label'); $table->timestamps();
        });
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); $table->string('email')->unique(); $table->timestamp('email_verified_at')->nullable();
            $table->string('phone', 40)->nullable(); $table->string('password'); $table->boolean('is_active')->default(true);
            $table->rememberToken(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary(); $table->string('token'); $table->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary(); $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable(); $table->text('user_agent')->nullable(); $table->longText('payload'); $table->integer('last_activity')->index();
        });
        Schema::create('specializations', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('patients', function (Blueprint $table): void {
            $table->id(); $table->string('patient_number', 24)->unique(); $table->string('first_name'); $table->string('last_name');
            $table->date('date_of_birth')->nullable(); $table->string('gender', 30)->nullable(); $table->string('phone', 40)->index();
            $table->string('email')->nullable()->index(); $table->text('address')->nullable(); $table->string('blood_group', 5)->nullable();
            $table->text('allergies')->nullable(); $table->text('medical_history')->nullable(); $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 40)->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); $table->softDeletes(); $table->index(['last_name', 'first_name']);
        });
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete(); $table->string('license_number')->nullable()->unique();
            $table->string('qualification')->nullable(); $table->decimal('consultation_fee', 10, 2)->default(0); $table->string('phone', 40)->nullable();
            $table->text('bio')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('doctor_schedules', function (Blueprint $table): void {
            $table->id(); $table->foreignId('doctor_id')->constrained()->cascadeOnDelete(); $table->unsignedTinyInteger('weekday');
            $table->time('starts_at'); $table->time('ends_at'); $table->unsignedSmallInteger('slot_minutes')->default(30); $table->boolean('is_available')->default(true); $table->timestamps();
            $table->unique(['doctor_id', 'weekday', 'starts_at', 'ends_at']);
        });
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id(); $table->string('reference', 24)->unique(); $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('starts_at')->index(); $table->dateTime('ends_at'); $table->string('status', 30)->default('scheduled')->index();
            $table->string('reason')->nullable(); $table->text('notes')->nullable(); $table->timestamp('reminder_sent_at')->nullable(); $table->timestamps(); $table->softDeletes();
            $table->index(['doctor_id', 'starts_at', 'ends_at']); $table->index(['patient_id', 'starts_at']);
        });
        Schema::create('consultations', function (Blueprint $table): void {
            $table->id(); $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete(); $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->text('symptoms')->nullable(); $table->text('diagnosis'); $table->text('examination_notes')->nullable();
            $table->text('treatment_plan')->nullable(); $table->text('follow_up_instructions')->nullable(); $table->date('follow_up_date')->nullable();
            $table->timestamp('consulted_at')->useCurrent(); $table->timestamps();
        });
        Schema::create('medical_records', function (Blueprint $table): void {
            $table->id(); $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->nullOnDelete(); $table->string('record_type'); $table->text('summary');
            $table->json('details')->nullable(); $table->timestamps(); $table->index(['patient_id', 'created_at']);
        });
        Schema::create('medicine_categories', function (Blueprint $table): void { $table->id(); $table->string('name')->unique(); $table->timestamps(); });
        Schema::create('suppliers', function (Blueprint $table): void { $table->id(); $table->string('name'); $table->string('contact_name')->nullable(); $table->string('phone', 40)->nullable(); $table->string('email')->nullable(); $table->text('address')->nullable(); $table->timestamps(); });
        Schema::create('medicines', function (Blueprint $table): void {
            $table->id(); $table->foreignId('category_id')->nullable()->constrained('medicine_categories')->nullOnDelete();
            $table->string('name')->index(); $table->string('generic_name')->nullable(); $table->string('sku')->unique(); $table->string('unit', 40)->default('unit');
            $table->unsignedInteger('reorder_level')->default(10); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('medicine_batches', function (Blueprint $table): void {
            $table->id(); $table->foreignId('medicine_id')->constrained()->cascadeOnDelete(); $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_number'); $table->date('expires_on')->index(); $table->unsignedInteger('quantity')->default(0);
            $table->decimal('purchase_price', 10, 2); $table->decimal('selling_price', 10, 2); $table->timestamps();
            $table->unique(['medicine_id', 'batch_number']); $table->index(['medicine_id', 'expires_on', 'quantity']);
        });
        Schema::create('prescriptions', function (Blueprint $table): void {
            $table->id(); $table->foreignId('consultation_id')->constrained()->cascadeOnDelete(); $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete(); $table->string('status', 24)->default('pending'); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('prescription_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('prescription_id')->constrained()->cascadeOnDelete(); $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->string('dosage'); $table->string('frequency'); $table->unsignedSmallInteger('duration_days'); $table->unsignedInteger('quantity');
            $table->text('instructions')->nullable(); $table->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id(); $table->foreignId('medicine_id')->constrained()->restrictOnDelete(); $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('type', 24); $table->integer('quantity');
            $table->string('reference_type')->nullable(); $table->unsignedBigInteger('reference_id')->nullable(); $table->text('notes')->nullable(); $table->timestamps();
            $table->index(['reference_type', 'reference_id']); $table->index(['medicine_id', 'created_at']);
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id(); $table->string('number', 32)->unique(); $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('unpaid')->index(); $table->char('currency', 3)->default('NPR'); $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0); $table->decimal('tax_percent', 5, 2)->default(0); $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0); $table->decimal('paid_total', 12, 2)->default(0); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('invoice_id')->constrained()->cascadeOnDelete(); $table->string('description');
            $table->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete(); $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2); $table->decimal('line_total', 12, 2); $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id(); $table->string('receipt_number', 32)->unique(); $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); $table->decimal('amount', 12, 2); $table->string('method', 24)->default('cash');
            $table->string('type', 16)->default('payment'); $table->string('reference')->nullable(); $table->timestamp('paid_at')->useCurrent(); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('clinic_settings', function (Blueprint $table): void { $table->id(); $table->string('key')->unique(); $table->longText('value')->nullable(); $table->timestamps(); });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action');
            $table->string('auditable_type')->nullable(); $table->unsignedBigInteger('auditable_id')->nullable(); $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable(); $table->timestamps(); $table->index(['auditable_type', 'auditable_id']);
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary(); $table->string('type'); $table->morphs('notifiable'); $table->text('data'); $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id(); $table->morphs('tokenable'); $table->string('name'); $table->string('token', 64)->unique();
            $table->text('abilities')->nullable(); $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
        Schema::create('cache', function (Blueprint $table): void { $table->string('key')->primary(); $table->mediumText('value'); $table->integer('expiration'); });
        Schema::create('cache_locks', function (Blueprint $table): void { $table->string('key')->primary(); $table->string('owner'); $table->integer('expiration'); });
        Schema::create('jobs', function (Blueprint $table): void { $table->id(); $table->string('queue')->index(); $table->longText('payload'); $table->unsignedTinyInteger('attempts'); $table->unsignedInteger('reserved_at')->nullable(); $table->unsignedInteger('available_at'); $table->unsignedInteger('created_at'); });
        Schema::create('job_batches', function (Blueprint $table): void { $table->string('id')->primary(); $table->string('name'); $table->integer('total_jobs'); $table->integer('pending_jobs'); $table->integer('failed_jobs'); $table->longText('failed_job_ids'); $table->mediumText('options')->nullable(); $table->integer('cancelled_at')->nullable(); $table->integer('created_at'); $table->integer('finished_at')->nullable(); });
        Schema::create('failed_jobs', function (Blueprint $table): void { $table->id(); $table->string('uuid')->unique(); $table->text('connection'); $table->text('queue'); $table->longText('payload'); $table->longText('exception'); $table->timestamp('failed_at')->useCurrent(); });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'job_batches', 'jobs', 'cache_locks', 'cache', 'personal_access_tokens', 'notifications', 'audit_logs', 'clinic_settings', 'payments', 'invoice_items', 'invoices', 'stock_movements', 'prescription_items', 'prescriptions', 'medicine_batches', 'medicines', 'suppliers', 'medicine_categories', 'medical_records', 'consultations', 'appointments', 'doctor_schedules', 'doctors', 'patients', 'specializations', 'sessions', 'password_reset_tokens', 'users', 'role_permissions', 'permissions', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
