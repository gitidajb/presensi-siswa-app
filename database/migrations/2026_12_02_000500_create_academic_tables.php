<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic operations: session times, subjects, teaching journal, per-school configs.
 * day_of_week is ISO-8601 (1 = Monday ... 7 = Sunday).
 * Student journal status: present | excused | sick | absent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_session_times', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_session_times');
            $table->unsignedSmallInteger('time_period');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('description')->nullable();
            $this->audit($table);
        });
        $this->uniqueActive('edu_session_times', 'edu_session_times_school_period_uq', 'school_institution_id, time_period');
        $this->check('edu_session_times', 'edu_session_times_range_chk', 'end_time > start_time');

        Schema::create('edu_subjects', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_subjects');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('edu_subjects', 'edu_subjects_school_code_uq', 'school_institution_id, code');

        Schema::create('edu_personnel_subjects', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_personnel_subjects');
            $table->foreignId('personnel_id')->constrained('edu_personnels')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('edu_subjects')->cascadeOnDelete();
            $this->audit($table);

            $table->index('subject_id', 'edu_personnel_subjects_subject_idx');
        });
        $this->uniqueActive('edu_personnel_subjects', 'edu_personnel_subjects_uq', 'personnel_id, subject_id');

        Schema::create('edu_journal_schedules', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_journal_schedules');
            $table->foreignId('subject_id')->constrained('edu_subjects')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('std_classes')->restrictOnDelete();
            $table->foreignId('personnel_id')->constrained('edu_personnels')->restrictOnDelete();
            $table->foreignId('start_session_time_id')->constrained('edu_session_times')->restrictOnDelete();
            $table->foreignId('end_session_time_id')->constrained('edu_session_times')->restrictOnDelete();
            $table->unsignedSmallInteger('day_of_week'); // 1..7
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['school_institution_id', 'class_id', 'day_of_week'], 'edu_jrnl_sched_class_day_idx');
            $table->index(['personnel_id', 'day_of_week'], 'edu_jrnl_sched_personnel_day_idx');
            $table->index('subject_id', 'edu_jrnl_sched_subject_idx');
        });
        $this->check('edu_journal_schedules', 'edu_jrnl_sched_dow_chk', 'day_of_week BETWEEN 1 AND 7');

        Schema::create('edu_journal_attendances', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_journal_attendances');
            $table->foreignId('personnel_id')->constrained('edu_personnels')->restrictOnDelete();
            $table->foreignId('journal_schedule_id')->constrained('edu_journal_schedules')->restrictOnDelete();
            $table->date('date');
            $table->string('subject');
            $table->string('topic');
            $table->text('note')->nullable();
            $this->audit($table);

            $table->index(['school_institution_id', 'date'], 'edu_jrnl_att_school_date_idx');
            $table->index(['personnel_id', 'date'], 'edu_jrnl_att_personnel_date_idx');
            $table->index(['journal_schedule_id', 'date'], 'edu_jrnl_att_schedule_date_idx');
        });

        Schema::create('edu_journal_student_attendances', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_journal_student_attendances');
            $table->foreignId('journal_attendance_id')->constrained('edu_journal_attendances')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->enum('status', ['present', 'excused', 'sick', 'absent']);
            $table->text('note')->nullable();
            $this->audit($table);

            $table->index(['student_id', 'status'], 'edu_jrnl_stu_att_student_status_idx');
        });
        $this->uniqueActive('edu_journal_student_attendances', 'edu_jrnl_stu_att_uq', 'journal_attendance_id, student_id');

        Schema::create('edu_configs', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_configs');
            $table->string('key', 100);
            $table->text('value');
            $table->enum('type', ['string', 'number', 'boolean', 'json']);
            $table->text('description')->nullable();
            $this->audit($table);
        });
        // $this->uniqueActive('edu_configs', 'edu_configs_school_key_uq', 'school_institution_id, key');
        $this->uniqueActive('edu_configs', 'edu_configs_school_key_uq', 'school_institution_id, `key`');
    }

    public function down(): void
    {
        foreach (
            [
                'edu_configs',
                'edu_journal_student_attendances',
                'edu_journal_attendances',
                'edu_journal_schedules',
                'edu_personnel_subjects',
                'edu_subjects',
                'edu_session_times',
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

    private function check(string $table, string $name, string $expr): void
    {
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expr})");
    }
};
