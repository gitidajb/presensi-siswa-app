<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Attendance core: schedule types, regular & special schedules, immutable snapshots,
 * attendances and automatic-attendance groups.
 *
 * day_of_week is ISO-8601 (1 = Monday ... 7 = Sunday) everywhere.
 *
 * Attendance statuses (English):
 *   status     : present | excused | sick | absent | exempt | late | early_leave
 *   status_in  : present | late           (check-in result)
 *   status_out : on_time | early_leave    (check-out result)
 */
return new class extends Migration
{
    private const STATUSES = ['present', 'excused', 'sick', 'absent', 'exempt', 'late', 'early_leave'];

    public function up(): void
    {
        Schema::create('core_schedule_types', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_schedule_types');
            $table->string('code', 50);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('core_schedule_types', 'core_sched_types_school_code_uq', 'school_institution_id, code');

        Schema::create('core_role_schedule_types', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_role_schedule_types');
            $table->foreignId('role_id')->constrained('core_roles')->cascadeOnDelete();
            $table->foreignId('schedule_type_id')->constrained('core_schedule_types')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index('schedule_type_id', 'core_role_sched_types_type_idx');
        });
        $this->uniqueActive('core_role_schedule_types', 'core_role_sched_types_uq', 'role_id, schedule_type_id');

        Schema::create('core_attendance_schedules', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_attendance_schedules');
            $table->foreignId('schedule_type_id')->constrained('core_schedule_types')->restrictOnDelete();
            $table->unsignedSmallInteger('day_of_week'); // 1..7
            $table->time('start_time')->nullable();      // check-in time
            $table->time('end_time')->nullable();        // check-out time
            $table->time('tolerance_time')->nullable();  // after this = late
            $table->time('min_check_in')->nullable();
            $table->time('max_check_in')->nullable();
            $table->time('min_check_out')->nullable();
            $table->time('max_check_out')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['school_institution_id', 'schedule_type_id', 'day_of_week'], 'core_att_sched_lookup_idx');
        });
        $this->check('core_attendance_schedules', 'core_att_sched_dow_chk', 'day_of_week BETWEEN 1 AND 7');

        // Special schedules (e.g. exams) for a date range.
        Schema::create('core_special_schedules', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_special_schedules');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['school_institution_id', 'is_active', 'start_date', 'end_date'], 'core_spec_sched_range_idx');
        });
        $this->check('core_special_schedules', 'core_spec_sched_dates_chk', 'end_date >= start_date');

        // min_check_in..start_time: on time | start_time..end_time: late | end_time..max_check_out: check-out window
        Schema::create('core_special_schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('special_schedule_id')->constrained('core_special_schedules')->cascadeOnDelete();
            $table->time('min_check_in');
            $table->time('start_time');
            $table->time('end_time');
            $table->time('max_check_out');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['special_schedule_id', 'sort_order'], 'core_spec_slots_sched_idx');
        });
        $this->check(
            'core_special_schedule_slots',
            'core_spec_slots_times_chk',
            'min_check_in <= start_time AND start_time <= end_time AND end_time <= max_check_out'
        );

        Schema::create('core_special_schedule_slot_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained('core_special_schedule_slots')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('std_classes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['slot_id', 'class_id'], 'core_spec_slot_classes_uq');
            $table->index('class_id', 'core_spec_slot_classes_class_idx');
        });

        // Immutable snapshots, de-duplicated by snapshot_hash and shared by many attendances.
        // No FK to the source rows on purpose: a snapshot must outlive its source.
        Schema::create('core_attendance_student_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('code', 100)->nullable(); // card / RFID code
            $table->string('name', 150)->nullable();
            $table->string('nisn', 20)->nullable();
            $table->string('nipd', 30)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('avatar')->nullable();
            $table->string('status', 20)->nullable();
            $table->char('snapshot_hash', 64);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'snapshot_hash'], 'cas_student_hash_uq');
        });

        Schema::create('core_attendance_classroom_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->string('code', 50)->nullable();
            $table->string('name', 100)->nullable();
            $table->char('snapshot_hash', 64);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'snapshot_hash'], 'cas_classroom_hash_uq');
        });

        Schema::create('core_attendance_semester_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('semester_id');
            $table->string('code', 50)->nullable();
            $table->string('name', 100)->nullable();
            $table->char('snapshot_hash', 64);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['semester_id', 'snapshot_hash'], 'cas_semester_hash_uq');
        });

        Schema::create('core_attendance_academic_year_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('academic_year_id');
            $table->string('code', 50)->nullable();
            $table->string('name', 100)->nullable();
            $table->char('snapshot_hash', 64);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'snapshot_hash'], 'cas_acad_year_hash_uq');
        });

        Schema::create('core_attendance_schedule_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('schedule_type_id')->nullable();
            $table->unsignedSmallInteger('day_of_week')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->time('tolerance_time')->nullable();
            $table->time('min_check_in')->nullable();
            $table->time('max_check_in')->nullable();
            $table->time('min_check_out')->nullable();
            $table->time('max_check_out')->nullable();
            $table->boolean('is_active')->default(true);
            $table->char('snapshot_hash', 64);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'snapshot_hash'], 'cas_schedule_hash_uq');
        });

        Schema::create('core_attendances', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_attendances');
            $table->foreignId('person_id')->constrained('core_persons')->restrictOnDelete();
            $table->foreignId('schedule_id')->constrained('core_attendance_schedules')->restrictOnDelete();
            $table->foreignId('special_schedule_slot_id')->nullable()->constrained('core_special_schedule_slots')->nullOnDelete(); // NULL = regular schedule
            $table->date('date');
            $table->timestamp('check_in')->nullable();
            $table->timestamp('check_out')->nullable();
            $table->enum('status', self::STATUSES)->default('present');
            $table->enum('status_in', ['present', 'late'])->nullable();
            $table->enum('status_out', ['on_time', 'early_leave'])->nullable();
            $table->string('method', 30)->nullable();
            $table->time('late_duration')->nullable();
            $table->time('early_leave_duration')->nullable();
            $table->text('note')->nullable();
            $table->text('documents')->nullable();
            // Snapshot links. Snapshots are never deleted, so these FKs are intentionally not indexed.
            $table->foreignId('student_snapshot_id')->nullable()->constrained('core_attendance_student_snapshots')->nullOnDelete();
            $table->foreignId('classroom_snapshot_id')->nullable()->constrained('core_attendance_classroom_snapshots')->nullOnDelete();
            $table->foreignId('semester_snapshot_id')->nullable()->constrained('core_attendance_semester_snapshots')->nullOnDelete();
            $table->foreignId('academic_year_snapshot_id')->nullable()->constrained('core_attendance_academic_year_snapshots')->nullOnDelete();
            $table->foreignId('schedule_snapshot_id')->nullable()->constrained('core_attendance_schedule_snapshots')->nullOnDelete();
            $this->audit($table);
            $table->index(['school_institution_id', 'date', 'status'], 'core_att_school_date_status_idx');
            $table->index(['person_id', 'date'], 'core_att_person_date_idx');
            $table->index(['schedule_id', 'date'], 'core_att_schedule_date_idx');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE INDEX core_att_special_slot_idx ON core_attendances (special_schedule_slot_id) '
                    . 'WHERE special_schedule_slot_id IS NOT NULL'
            );
        } else {
            DB::statement('CREATE INDEX core_att_special_slot_idx ON core_attendances (special_schedule_slot_id)');
        }
        // Automatic attendance groups (formerly code_attendance_automatics).
        Schema::create('core_auto_attendance_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_institution_id')->nullable()
                ->constrained('sys_school_institutions', 'id', 'core_auto_att_groups_school_fk')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->enum('status', self::STATUSES)->default('present');
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('active_days')->default(DB::raw("'[1,2,3,4,5,6,7]'::jsonb")); // ISO weekdays
            } else {
                $table->json('active_days')->default(DB::raw("('[1,2,3,4,5,6,7]')")); // ISO weekdays
            }
            $table->boolean('is_active')->default(true);
            $this->audit($table);
            $table->index(['school_institution_id', 'is_active'], 'core_auto_att_groups_school_idx');
        });
        $this->check(
            'core_auto_attendance_groups',
            'core_auto_att_groups_dates_chk',
            'start_date IS NULL OR end_date IS NULL OR end_date >= start_date'
        );
        Schema::create('core_auto_attendance_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('core_auto_attendance_groups')->cascadeOnDelete();
            $table->string('referenceable_type', 50);
            $table->unsignedBigInteger('referenceable_id');
            $table->timestamps();
            $table->unique(['group_id', 'referenceable_type', 'referenceable_id'], 'core_auto_att_members_uq');
            $table->index(['referenceable_type', 'referenceable_id'], 'core_auto_att_members_ref_idx');
        });
    }
    public function down(): void
    {
        foreach (
            [
                'core_auto_attendance_group_members',
                'core_auto_attendance_groups',
                'core_attendances',
                'core_attendance_schedule_snapshots',
                'core_attendance_academic_year_snapshots',
                'core_attendance_semester_snapshots',
                'core_attendance_classroom_snapshots',
                'core_attendance_student_snapshots',
                'core_special_schedule_slot_classes',
                'core_special_schedule_slots',
                'core_special_schedules',
                'core_attendance_schedules',
                'core_role_schedule_types',
                'core_schedule_types',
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
