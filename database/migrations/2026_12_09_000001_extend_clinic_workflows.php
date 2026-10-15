<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('profile_photo_path')->nullable()->after('phone');
        });
        Schema::table('doctors', function (Blueprint $table): void {
            $table->unsignedSmallInteger('experience_years')->default(0)->after('qualification');
        });
        Schema::table('doctor_schedules', function (Blueprint $table): void {
            $table->time('break_starts_at')->nullable()->after('ends_at');
            $table->time('break_ends_at')->nullable()->after('break_starts_at');
        });
        Schema::table('medicines', function (Blueprint $table): void {
            $table->string('brand')->nullable()->after('name');
            $table->string('manufacturer')->nullable()->after('generic_name');
        });
        Schema::table('medicine_batches', function (Blueprint $table): void {
            $table->timestamp('expiry_alert_sent_at')->nullable()->after('quantity');
        });
        Schema::table('consultations', function (Blueprint $table): void {
            $table->timestamp('follow_up_reminded_at')->nullable()->after('follow_up_date');
            $table->text('doctor_notes')->nullable()->after('examination_notes');
        });
        Schema::table('patients', function (Blueprint $table): void {
            $table->text('chronic_conditions')->nullable()->after('medical_history');
        });
        Schema::create('login_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->index();
            $table->string('action', 24);
            $table->boolean('succeeded')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('medical_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
            $table->index(['patient_id', 'created_at']);
        });
        Schema::create('clinic_services', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->foreignId('clinic_service_id')->nullable()->after('medicine_id')->constrained('clinic_services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('clinic_service_id'));
        Schema::dropIfExists('clinic_services');
        Schema::dropIfExists('medical_documents');
        Schema::dropIfExists('login_activities');
        Schema::table('consultations', fn (Blueprint $table) => $table->dropColumn('follow_up_reminded_at'));
        Schema::table('consultations', fn (Blueprint $table) => $table->dropColumn('doctor_notes'));
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn('chronic_conditions'));
        Schema::table('medicine_batches', fn (Blueprint $table) => $table->dropColumn('expiry_alert_sent_at'));
        Schema::table('medicines', fn (Blueprint $table) => $table->dropColumn(['brand', 'manufacturer']));
        Schema::table('doctor_schedules', fn (Blueprint $table) => $table->dropColumn(['break_starts_at', 'break_ends_at']));
        Schema::table('doctors', fn (Blueprint $table) => $table->dropColumn('experience_years'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('profile_photo_path'));
    }
};
