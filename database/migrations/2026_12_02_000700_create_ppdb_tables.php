<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PPDB (new student admission). Majors are the shared master table `sys_majors`.
 * Applicant status: pending | verified | rejected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_registration_schedules', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'ppdb_registration_schedules');
            $table->string('name', 150);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quota')->default(0);
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->text('description')->nullable();
            $this->audit($table);

            $table->index(['school_institution_id', 'status'], 'ppdb_reg_sched_school_status_idx');
        });
        $this->check('ppdb_registration_schedules', 'ppdb_reg_sched_dates_chk', 'end_date >= start_date');
        $this->check('ppdb_registration_schedules', 'ppdb_reg_sched_quota_chk', 'quota >= 0');

        Schema::create('ppdb_registration_documents', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'ppdb_registration_documents');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->jsonb('allowed_extensions'); // e.g. ["pdf","jpg","png"]
            $table->unsignedInteger('max_size_kb')->default(2048);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['school_institution_id', 'is_active', 'sort_order'], 'ppdb_reg_docs_school_active_idx');
        });

        Schema::create('ppdb_applicants', function (Blueprint $table) {
            $table->id();
            $table->string('token', 20)->unique('ppdb_applicants_token_uq');
            $this->tenant($table, 'ppdb_applicants');
            $table->foreignId('major_id')->nullable()->constrained('sys_majors')->nullOnDelete();
            $table->foreignId('registration_schedule_id')->nullable()->constrained('ppdb_registration_schedules')->nullOnDelete();

            // Step 1: personal data
            $table->string('full_name', 150);
            $table->enum('gender', ['male', 'female']);
            $table->string('nik', 16);
            $table->string('family_card_number', 16);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('birth_certificate_number', 50)->nullable();
            $table->string('religion', 50);
            $table->enum('citizenship', ['citizen', 'foreigner']);

            // Address
            $table->text('address');
            $table->string('rt', 5);
            $table->string('rw', 5);
            $table->string('hamlet', 100)->nullable();
            $table->string('village', 100);
            $table->string('district', 100);
            $table->string('postal_code', 10);

            // Contact
            $table->string('phone_number', 30);
            $table->string('email', 150)->nullable();

            // Step 2: parents / guardian
            foreach (['father', 'mother', 'guardian'] as $parent) {
                $table->string("{$parent}_name", 150)->nullable();
                $table->string("{$parent}_nik", 16)->nullable();
                $table->unsignedSmallInteger("{$parent}_birth_year")->nullable();
                $table->string("{$parent}_education", 100)->nullable();
                $table->string("{$parent}_occupation", 100)->nullable();
                $table->string("{$parent}_income", 100)->nullable();
            }

            // Step 3: physical data & transportation
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->unsignedSmallInteger('head_circumference_cm')->nullable();
            $table->decimal('distance_to_school_km', 5, 2)->nullable();
            $table->unsignedSmallInteger('travel_hours')->nullable();
            $table->unsignedSmallInteger('travel_minutes')->nullable();
            $table->unsignedSmallInteger('siblings_count')->nullable();

            // Step 4: achievement & welfare programs
            $table->string('achievement_type', 100)->nullable();
            $table->string('achievement_level', 100)->nullable();
            $table->string('achievement_name')->nullable();
            $table->unsignedSmallInteger('achievement_year')->nullable();
            $table->string('achievement_organizer')->nullable();
            $table->string('kks_number', 50)->nullable();
            $table->string('pkh_number', 50)->nullable();
            $table->string('kip_number', 50)->nullable();

            // Step 5: previous school
            $table->string('previous_school_name');
            $table->string('exam_number', 50)->nullable();
            $table->string('diploma_number', 50)->nullable();
            $table->string('skhun_number', 50)->nullable();

            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->unique(['school_institution_id', 'nik'], 'ppdb_applicants_school_nik_uq');
            $table->index(['school_institution_id', 'status', 'created_at'], 'ppdb_applicants_school_status_idx');
            $table->index(['registration_schedule_id', 'status'], 'ppdb_applicants_schedule_idx');
            $table->index('major_id', 'ppdb_applicants_major_idx');
        });

        Schema::create('ppdb_applicant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('ppdb_applicants')->cascadeOnDelete();
            $table->foreignId('registration_document_id')->nullable()->constrained('ppdb_registration_documents')->nullOnDelete();
            $table->string('name', 150); // copy of the document name at upload time
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size')->default(0); // bytes
            $table->timestamps();

            $table->index('applicant_id', 'ppdb_app_docs_applicant_idx');
        });

        Schema::create('ppdb_settings', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'ppdb_settings');
            $table->string('key', 100);
            $table->text('value')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['school_institution_id', 'key'], 'ppdb_settings_school_key_uq');
        });
    }

    public function down(): void
    {
        foreach ([
            'ppdb_settings', 'ppdb_applicant_documents', 'ppdb_applicants',
            'ppdb_registration_documents', 'ppdb_registration_schedules',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }

    private function audit(Blueprint $table): void
    {
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->unsignedBigInteger('deleted_by')->nullable();
        $table->timestamps();
        $table->softDeletes();
    }

    private function tenant(Blueprint $table, string $tableName): void
    {
        $table->foreignId('school_institution_id')
            ->constrained('sys_school_institutions', 'id', $tableName . '_school_fk')
            ->restrictOnDelete();
    }

    private function check(string $table, string $name, string $expr): void
    {
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expr})");
    }
};
