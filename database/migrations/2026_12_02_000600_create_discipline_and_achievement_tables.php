<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Student discipline (violations, SP letters, counseling), achievements and the point ledger.
 *
 * Violation status   : created | under_review | approved | rejected | coaching | completed
 * Achievement status : created | under_review | approved | rejected | completed
 * SP letter status   : draft | published | acknowledged | revoked
 *
 * History/transaction tables reference students and classrooms with RESTRICT (never cascade-delete history).
 * `edu_student_point_transactions` is the highest-volume table here, so it carries only the indexes it needs.
 */
return new class extends Migration
{
    private const VIOLATION_STATUSES = ['created', 'under_review', 'approved', 'rejected', 'coaching', 'completed'];
    private const ACHIEVEMENT_STATUSES = ['created', 'under_review', 'approved', 'rejected', 'completed'];

    public function up(): void
    {
        /* ------------------------------------------------------------ violations */
        Schema::create('edu_violation_severities', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_violation_severities');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('edu_violation_severities', 'edu_viol_sev_school_code_uq', 'school_institution_id, code');

        Schema::create('edu_violation_categories', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_violation_categories');
            $table->foreignId('violation_severity_id')->constrained('edu_violation_severities')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('points')->default(0);
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index('violation_severity_id', 'edu_viol_cat_severity_idx');
        });
        $this->uniqueActive('edu_violation_categories', 'edu_viol_cat_school_code_uq', 'school_institution_id, code');
        $this->check('edu_violation_categories', 'edu_viol_cat_points_chk', 'points >= 0');

        Schema::create('edu_sp_rules', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_sp_rules');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sp_level')->comment('1=SP1, 2=SP2, 3=SP3, 4=SKET');
            $table->unsignedInteger('points')->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['school_institution_id', 'sp_level', 'is_active'], 'edu_sp_rules_level_idx');
        });
        $this->uniqueActive('edu_sp_rules', 'edu_sp_rules_school_code_uq', 'school_institution_id, code');
        $this->check('edu_sp_rules', 'edu_sp_rules_points_chk', 'points >= 0');

        /* ------------------------------------------------------------ points */
        Schema::create('edu_student_points', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_points');
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('std_student_classrooms')->restrictOnDelete();
            $table->integer('reward_points')->default(0);
            $table->integer('violation_points')->default(0);
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['student_id', 'is_active'], 'edu_stu_points_student_idx');
            $table->index(['school_institution_id', 'classroom_id'], 'edu_stu_points_classroom_idx');
        });
        $this->uniqueActive(
            'edu_student_points',
            'edu_stu_points_period_uq',
            'school_institution_id, academic_year_id, semester_id, student_id'
        );

        // Ledger. source_type should be a short morph alias; (source_type, source_id, source_key) identifies the origin.
        Schema::create('edu_student_point_transactions', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_point_transactions');
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('std_student_classrooms')->restrictOnDelete();
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_key', 30)->nullable(); // e.g. check_in / check_out
            $table->string('title', 150)->nullable();
            $table->text('description')->nullable();
            $table->integer('points_delta'); // positive = reward, negative = violation
            $table->timestamp('occurred_at');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_institution_id', 'student_id', 'occurred_at'], 'edu_sptrx_student_date_idx');
            $table->index(['source_type', 'source_id', 'source_key'], 'edu_sptrx_source_idx');
            $table->index(['classroom_id', 'student_id'], 'edu_sptrx_classroom_student_idx');
        });

        /* ------------------------------------------------------------ violations records */
        Schema::create('edu_student_violations', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_violations');
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('std_student_classrooms')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('edu_violation_categories')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->text('description')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('evidence_path')->nullable();
            $table->enum('status', self::VIOLATION_STATUSES)->default('created');
            $this->audit($table);

            $table->index(['school_institution_id', 'student_id', 'occurred_at'], 'edu_sviol_student_date_idx');
            $table->index(['school_institution_id', 'category_id', 'status'], 'edu_sviol_category_status_idx');
            $table->index(['academic_year_id', 'student_id'], 'edu_sviol_year_student_idx');
            $table->index(['school_institution_id', 'classroom_id'], 'edu_sviol_classroom_idx');
        });

        Schema::create('edu_student_violation_statuses', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_violation_statuses');
            $table->foreignId('student_violation_id')->constrained('edu_student_violations')->cascadeOnDelete();
            $table->enum('status', self::VIOLATION_STATUSES)->default('created');
            $table->text('system_note')->nullable();
            $table->text('reporter_note')->nullable();
            $table->string('evidence_path')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['student_violation_id', 'created_at'], 'edu_sviol_status_history_idx');
        });

        /* ------------------------------------------------------------ SP letters */
        Schema::create('edu_student_sp_letters', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_sp_letters');
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->foreignId('sp_rule_id')->constrained('edu_sp_rules')->restrictOnDelete();
            $table->string('letter_number', 100)->nullable(); // assigned when published; drafts have none
            $table->string('summons_number', 100)->nullable(); // SPEM, issued with SP II and SKET
            $table->timestamp('summons_issued_at')->nullable();
            $table->date('issued_at');
            $table->text('reason_description')->nullable();
            $table->string('document_path')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('snapshot')->nullable();
            } else {
                $table->json('snapshot')->nullable();
            }
            $table->enum('status', ['draft', 'published', 'acknowledged', 'revoked'])->default('draft');
            $this->audit($table);
            $table->index(['school_institution_id', 'student_id'], 'edu_sp_letters_student_idx');
            $table->index('sp_rule_id', 'edu_sp_letters_rule_idx');
        });
        $this->uniqueActive('edu_student_sp_letters', 'edu_sp_letters_number_uq', 'school_institution_id, letter_number');
        $this->uniqueActive('edu_student_sp_letters', 'edu_sp_letters_summons_uq', 'school_institution_id, summons_number');
        Schema::create('edu_student_sp_letter_statuses', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_sp_letter_statuses');
            $table->foreignId('student_sp_letter_id')->constrained('edu_student_sp_letters')->cascadeOnDelete();
            $table->enum('status', ['draft', 'published', 'acknowledged', 'revoked'])->default('draft');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable(); // NULL = created by the system (scheduled job)
            $table->timestamps();
            $table->index(['student_sp_letter_id', 'created_at'], 'edu_spl_status_history_idx');
        });
        /* ------------------------------------------------------------ counseling */
        Schema::create('edu_student_counseling_minutes', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_counseling_minutes');
            $table->foreignId('student_violation_id')->nullable()->constrained('edu_student_violations')->nullOnDelete();
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->string('document_number', 100);
            $table->timestamp('session_at');
            $table->text('problem_description')->nullable();
            $table->text('counseling_result')->nullable();
            $table->text('action_agreement')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('snapshot')->nullable(); // frozen document content (student, violation, text)
            } else {
                $table->json('snapshot')->nullable(); // frozen document content (student, violation, text)
            }
            $table->string('pdf_template_code', 50)->nullable();
            $table->string('document_path')->nullable();
            $table->timestamp('student_signed_at')->nullable();
            $table->timestamp('guardian_signed_at')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'escalated'])->default('completed');
            $this->audit($table);
            $table->index(['school_institution_id', 'student_id'], 'edu_counseling_student_idx');
            $table->index(['school_institution_id', 'status'], 'edu_counseling_status_idx');
        });
        $this->uniqueActive('edu_student_counseling_minutes', 'edu_counseling_doc_number_uq', 'school_institution_id, document_number');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE INDEX edu_counseling_violation_idx ON edu_student_counseling_minutes (student_violation_id) '
                    . 'WHERE student_violation_id IS NOT NULL'
            );
        } else {
            DB::statement('CREATE INDEX edu_counseling_violation_idx ON edu_student_counseling_minutes (student_violation_id)');
        }
        /* ------------------------------------------------------------ achievements */
        Schema::create('edu_achievement_severities', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_achievement_severities');
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('edu_achievement_severities', 'edu_ach_sev_school_code_uq', 'school_institution_id, code');
        Schema::create('edu_achievement_categories', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_achievement_categories');
            $table->foreignId('achievement_severity_id')->constrained('edu_achievement_severities')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('points')->default(0);
            $table->boolean('is_active')->default(true);
            $this->audit($table);
            $table->index('achievement_severity_id', 'edu_ach_cat_severity_idx');
        });
        $this->uniqueActive('edu_achievement_categories', 'edu_ach_cat_school_code_uq', 'school_institution_id, code');
        $this->check('edu_achievement_categories', 'edu_ach_cat_points_chk', 'points >= 0');
        Schema::create('edu_student_achievements', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_achievements');
            $table->foreignId('student_id')->constrained('std_students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('std_student_classrooms')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('edu_achievement_categories')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('sys_academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('sys_semesters')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->text('description')->nullable();
            $table->string('evidence_path')->nullable();
            $table->enum('status', self::ACHIEVEMENT_STATUSES)->default('created');
            $this->audit($table);
            $table->index(['school_institution_id', 'student_id', 'occurred_at'], 'edu_sach_student_date_idx');
            $table->index(['school_institution_id', 'category_id', 'status'], 'edu_sach_category_status_idx');
            $table->index(['academic_year_id', 'student_id'], 'edu_sach_year_student_idx');
            $table->index(['school_institution_id', 'classroom_id'], 'edu_sach_classroom_idx');
        });
        Schema::create('edu_student_achievement_statuses', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_student_achievement_statuses');
            $table->foreignId('student_achievement_id')->constrained('edu_student_achievements', 'id', 'edu_sach_status_achievement_fk')->cascadeOnDelete();
            $table->enum('status', self::ACHIEVEMENT_STATUSES)->default('created');
            $table->text('system_note')->nullable();
            $table->text('reviewer_note')->nullable();
            $table->string('evidence_path')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['student_achievement_id', 'created_at'], 'edu_sach_status_history_idx');
        });
    }
    public function down(): void
    {
        foreach (
            [
                'edu_student_achievement_statuses',
                'edu_student_achievements',
                'edu_achievement_categories',
                'edu_achievement_severities',
                'edu_student_counseling_minutes',
                'edu_student_sp_letter_statuses',
                'edu_student_sp_letters',
                'edu_student_violation_statuses',
                'edu_student_violations',
                'edu_student_point_transactions',
                'edu_student_points',
                'edu_sp_rules',
                'edu_violation_categories',
                'edu_violation_severities',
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