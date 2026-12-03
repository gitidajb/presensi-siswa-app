<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Students. `std_students` holds identity + status only. Contact, address, transportation,
 * assistance (KIP/KPS/PIP), bank, registration and previous-education data live ONLY in their
 * dedicated child tables (previously duplicated as flat columns on std_students).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('std_classes', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_classes');
            $table->foreignId('personnel_id')->nullable()->constrained('edu_personnels')->nullOnDelete(); // homeroom teacher
            $table->string('code', 50);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index('personnel_id', 'std_classes_personnel_idx');
        });
        $this->uniqueActive('std_classes', 'std_classes_school_code_uq', 'school_institution_id, code');
        $this->uniqueActive('std_classes', 'std_classes_school_sort_uq', 'school_institution_id, sort_order');

        Schema::create('std_students', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_students');
            $table->foreignId('major_id')->nullable()->constrained('sys_majors')->nullOnDelete();
            $table->string('name', 150);
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->string('nisn', 20)->nullable();
            $table->string('nik', 25)->nullable();
            $table->string('nipd', 30)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('special_needs')->nullable();
            $table->string('birth_certificate_number', 50)->nullable();
            $table->string('family_card_number', 25)->nullable();
            $table->unsignedSmallInteger('birth_order')->nullable();
            $table->unsignedSmallInteger('siblings_count')->nullable();
            $table->string('siblings_description')->nullable();
            $table->enum('status', ['active', 'inactive', 'transferred', 'graduated'])->default('active');
            $table->string('avatar')->default('avatar/user.png');
            $table->text('notes')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->timestamp('graduated_at')->nullable();
            $this->audit($table);

            // list/filter/sort per school (also covers school-only lookups)
            $table->index(['school_institution_id', 'status', 'name'], 'std_students_school_status_name_idx');
            $table->index(['school_institution_id', 'nisn'], 'std_students_school_nisn_idx');
            $table->index(['school_institution_id', 'nik'], 'std_students_school_nik_idx');
            $table->index(['school_institution_id', 'nipd'], 'std_students_school_nipd_idx');
            $table->index('major_id', 'std_students_major_idx');
        });

        Schema::create('std_student_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->enum('address_type', ['domicile', 'registration'])->default('domicile');
            $table->text('address')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('hamlet', 100)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('regency', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'address_type'], 'std_stu_addr_student_type_idx');
        });

        Schema::create('std_student_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->enum('contact_type', ['phone', 'mobile', 'email']);
            $table->string('contact_value', 150);
            $table->boolean('is_primary')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'contact_type'], 'std_stu_contacts_student_type_idx');
        });

        Schema::create('std_student_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->enum('relationship', ['father', 'mother', 'guardian']);
            $table->string('name', 150)->nullable();
            $table->string('nik', 25)->nullable();
            $table->date('birth_date')->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('education', 100)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('income', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('status', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $this->uniqueActive('std_student_parents', 'std_stu_parents_student_rel_uq', 'student_id, relationship');

        Schema::create('std_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('hamlet', 100)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('regency', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('education_level', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name', 'std_schools_name_idx');
        });

        Schema::create('std_student_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained('std_schools')->nullOnDelete();
            $table->string('school_name')->nullable();
            $table->text('school_address')->nullable();
            $table->string('education_level', 50)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->string('skhun_number', 50)->nullable();
            $table->string('diploma_number', 50)->nullable();
            $table->string('exam_participant_number', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_edu_student_idx');
            $table->index('school_id', 'std_stu_edu_school_idx');
        });

        Schema::create('std_student_classrooms', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_student_classrooms');
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('std_classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $this->audit($table);

            $table->index(['student_id', 'academic_year_id', 'semester_id'], 'std_stu_classrooms_student_idx');
            $table->index(['class_id', 'academic_year_id', 'semester_id'], 'std_stu_classrooms_class_idx');
        });

        // Import-oriented enrollment record (Dapodik sheets). Class history used by the app is std_student_classrooms.
        Schema::create('std_student_enrollments', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_student_enrollments');
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('std_classes')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->string('nipd', 30)->nullable();
            $table->string('study_group', 100)->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('status', 50)->nullable();
            $table->string('source_sheet', 100)->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->date('enrolled_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'academic_year_id'], 'std_stu_enroll_student_year_idx');
            $table->index(['class_id', 'academic_year_id'], 'std_stu_enroll_class_year_idx');
        });

        Schema::create('std_student_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('head_circumference_cm', 6, 2)->nullable();
            $table->date('measured_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'measured_at'], 'std_stu_meas_student_date_idx');
        });

        Schema::create('std_student_transportations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->string('living_arrangement', 100)->nullable();
            $table->string('transportation', 100)->nullable();
            $table->decimal('distance_to_school_km', 8, 2)->nullable();
            $table->string('travel_time', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_transport_student_idx');
        });

        Schema::create('std_student_assistances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->boolean('is_kps_recipient')->nullable();
            $table->string('kps_number', 50)->nullable();
            $table->boolean('is_kip_recipient')->nullable();
            $table->string('kip_number', 50)->nullable();
            $table->string('kip_name', 150)->nullable();
            $table->string('kks_number', 50)->nullable();
            $table->boolean('is_pip_eligible')->nullable();
            $table->text('pip_eligibility_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_assist_student_idx');
        });

        Schema::create('std_student_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->string('bank_name', 100)->nullable();
            $table->string('account_number', 50)->nullable();
            $table->string('account_holder', 150)->nullable();
            $table->boolean('is_primary')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_bank_student_idx');
        });

        Schema::create('std_student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('document_number', 100)->nullable();
            $table->string('status', 30)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->text('notes')->nullable();
            $this->audit($table);

            $table->index(['student_id', 'document_type'], 'std_stu_docs_student_type_idx');
        });

        Schema::create('std_student_registrations', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_student_registrations');
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->string('registration_number', 50)->nullable();
            $table->date('registration_date')->nullable();
            $table->string('committee', 150)->nullable();
            $table->string('first_major_choice', 150)->nullable();
            $table->string('second_major_choice', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_reg_student_idx');
            $table->index(['school_institution_id', 'registration_number'], 'std_stu_reg_school_number_idx');
        });

        Schema::create('std_student_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->string('identifier_type', 50);
            $table->string('identifier_value', 100);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id', 'std_stu_ident_student_idx');
            $table->index(['identifier_type', 'identifier_value'], 'std_stu_ident_lookup_idx');
        });

        Schema::create('std_student_boardings', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'std_student_boardings');
            $table->foreignId('student_id')->constrained('std_students')->cascadeOnDelete();
            $table->foreignId('boarding_id')->constrained('sys_boardings')->restrictOnDelete();
            $table->string('room', 50)->nullable();
            $table->date('entered_at')->nullable();
            $table->date('exited_at')->nullable();
            $table->enum('status', ['active', 'exited'])->default('active');
            $table->text('notes')->nullable();
            $this->audit($table);

            $table->index(['student_id', 'status'], 'std_stu_boardings_student_idx');
            $table->index(['boarding_id', 'status'], 'std_stu_boardings_boarding_idx');
        });

        // Calendar <-> class. No rows = applies to all classes.
        Schema::create('sys_academic_calendar_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_calendar_id')->constrained('sys_academic_calendars')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('std_classes')->cascadeOnDelete();

            $table->unique(['academic_calendar_id', 'class_id'], 'sys_acad_cal_classes_uq');
            $table->index('class_id', 'sys_acad_cal_classes_class_idx');
        });
    }

    public function down(): void
    {
        foreach (
            [
                'sys_academic_calendar_classes',
                'std_student_boardings',
                'std_student_identifiers',
                'std_student_registrations',
                'std_student_documents',
                'std_student_bank_accounts',
                'std_student_assistances',
                'std_student_transportations',
                'std_student_measurements',
                'std_student_enrollments',
                'std_student_classrooms',
                'std_student_educations',
                'std_schools',
                'std_student_parents',
                'std_student_contacts',
                'std_student_addresses',
                'std_students',
                'std_classes',
            ] as $t
        ) {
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

    private function uniqueActive(string $table, string $name, string $columns): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$columns}) WHERE deleted_at IS NULL");
            return;
        }

        // Solusi untuk MariaDB / MySQL menggunakan kolom virtual
        $activeCol = "{$name}_active";
        DB::statement("ALTER TABLE {$table} ADD {$activeCol} TINYINT(1) GENERATED ALWAYS AS (IF(deleted_at IS NULL, 1, NULL)) VIRTUAL");
        DB::statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$columns}, {$activeCol})");
    }
};
