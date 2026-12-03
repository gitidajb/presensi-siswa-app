<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * System / master data: school levels, institutions, academic years, semesters,
 * roles, majors, calendars, boardings, global configs.
 *
 * Conventions (all migrations):
 *  - Audit columns (created_by/updated_by/deleted_by) are plain nullable bigints: no FK, no index.
 *    This avoids circular dependencies with `users` and extra write overhead; users are soft-deleted.
 *  - Tenant FK `school_institution_id` is RESTRICT (never cascade-wipe a tenant).
 *  - Unique rules on soft-deletable tables are PARTIAL unique indexes (WHERE deleted_at IS NULL)
 *    so a soft-deleted row never blocks re-using a code/name.
 *  - Index/constraint names are explicit and < 63 chars (PostgreSQL limit; names are schema-wide).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_school_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50);
            $this->audit($table);
        });
        $this->uniqueActive('sys_school_levels', 'sys_school_levels_code_uq', 'code');

        Schema::create('sys_school_institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slogan')->nullable();
            $table->foreignId('school_level_id')->constrained('sys_school_levels')->restrictOnDelete();
            $table->string('principal_name', 150)->nullable();
            $table->string('logo')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('background')->nullable();
            $table->string('text_color', 30)->nullable();
            $table->boolean('snapshot')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $this->audit($table);

            $table->index('school_level_id', 'sys_school_inst_level_idx');
        });

        Schema::create('sys_academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $this->audit($table);
        });
        $this->uniqueActive('sys_academic_years', 'sys_academic_years_code_uq', 'code');

        Schema::create('sys_semesters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $this->audit($table);
        });
        $this->uniqueActive('sys_semesters', 'sys_semesters_code_uq', 'code');

        Schema::create('sys_roles', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'sys_roles');
            $table->string('name', 100);
            $table->boolean('is_main')->default(false);
            $this->audit($table);
        });
        $this->uniqueActive('sys_roles', 'sys_roles_school_name_uq', 'school_institution_id, name');

        // Master majors (formerly ppdb_jurusans). Used by students AND PPDB applicants.
        Schema::create('sys_majors', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'sys_majors');
            $table->string('name', 150);
            $table->string('code', 50); // e.g. TKJ, RPL
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('sys_majors', 'sys_majors_school_code_uq', 'school_institution_id, code');

        Schema::create('sys_academic_calendars', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'sys_academic_calendars');
            $table->string('name', 150);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('description')->nullable();
            $table->boolean('is_attendance_exempt')->default(false);
            $this->audit($table);

            $table->index(['school_institution_id', 'start_date', 'end_date'], 'sys_acad_cal_period_idx');
        });
        $this->check('sys_academic_calendars', 'sys_acad_cal_dates_chk', 'end_date >= start_date');

        Schema::create('sys_boardings', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'sys_boardings');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->enum('type', ['male', 'female', 'mixed'])->default('mixed');
            $table->unsignedInteger('capacity')->nullable(); // NULL = unlimited
            $table->string('location')->nullable();
            $table->string('supervisor_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('sys_boardings', 'sys_boardings_school_code_uq', 'school_institution_id, code');
        $this->check('sys_boardings', 'sys_boardings_capacity_chk', 'capacity IS NULL OR capacity >= 0');

        // Global key/value application config (formerly `configs`).
        Schema::create('sys_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique('sys_configs_name_uq');
            $table->text('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'sys_configs', 'sys_boardings', 'sys_academic_calendars', 'sys_majors', 'sys_roles',
            'sys_semesters', 'sys_academic_years', 'sys_school_institutions', 'sys_school_levels',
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
