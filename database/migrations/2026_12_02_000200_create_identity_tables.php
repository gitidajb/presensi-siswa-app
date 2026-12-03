<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identity & access: core roles, personnel, users, sessions, persons (attendance subjects).
 * `edu_personnels` is created before `users` so users.personnel_id can be a real FK from day one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('core_roles', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_roles');
            $table->string('code', 50);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('core_roles', 'core_roles_school_code_uq', 'school_institution_id, code');

        Schema::create('edu_personnels', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_personnels');
            $table->string('nip', 50)->nullable();
            $table->string('name', 150);
            $table->enum('gender', ['male', 'female']);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date');
            $table->date('hire_date');
            $table->string('address')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->enum('status', ['active', 'on_leave', 'left', 'retired'])->default('active');
            $table->boolean('is_active')->default(true);
            $table->string('avatar')->default('avatar/user.png');
            $this->audit($table);
        });
        $this->uniqueActive('edu_personnels', 'edu_personnels_school_nip_uq', 'school_institution_id, nip');
        $this->uniqueActive('edu_personnels', 'edu_personnels_school_email_uq', 'school_institution_id, email');

        Schema::create('edu_personnel_roles', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'edu_personnel_roles');
            $table->foreignId('personnel_id')->constrained('edu_personnels')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('core_roles')->cascadeOnDelete();
            $this->audit($table);

            $table->index('role_id', 'edu_personnel_roles_role_idx');
        });
        $this->uniqueActive('edu_personnel_roles', 'edu_personnel_roles_uq', 'personnel_id, role_id');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('sys_roles')->restrictOnDelete();
            $this->tenant($table, 'users');
            $table->foreignId('personnel_id')->nullable()->constrained('edu_personnels')->nullOnDelete();
            $table->string('username', 100);
            $table->string('email', 150);
            $table->string('phone_number', 30)->nullable();
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->enum('status', ['active', 'inactive', 'out'])->default('active');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar')->default('avatar/user.png');
            $table->rememberToken();
            $this->audit($table);

            $table->index(['school_institution_id', 'status'], 'users_school_status_idx');
            $table->index('role_id', 'users_role_idx');
            $table->index('personnel_id', 'users_personnel_idx');
        });
        // Application should store e-mail lower-cased (PostgreSQL unique is case-sensitive).
        $this->uniqueActive('users', 'users_username_uq', 'username');
        $this->uniqueActive('users', 'users_email_uq', 'email');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity')->index();
        });

        // A "person" is anyone who can be recorded in attendance (student or personnel), polymorphic.
        // Use a short morph alias in `referenceable_type` (Relation::enforceMorphMap).
        Schema::create('core_persons', function (Blueprint $table) {
            $table->id();
            $this->tenant($table, 'core_persons');
            $table->string('code', 100); // card / RFID code
            $table->string('referenceable_type', 50);
            $table->unsignedBigInteger('referenceable_id');
            $table->enum('status', ['active', 'inactive', 'out'])->default('active');
            $this->audit($table);

            $table->index(['school_institution_id', 'status'], 'core_persons_school_status_idx');
        });
        $this->uniqueActive('core_persons', 'core_persons_code_uq', 'code');
        $this->uniqueActive('core_persons', 'core_persons_ref_uq', 'referenceable_type, referenceable_id');
    }

    public function down(): void
    {
        foreach (
            [
                'core_persons',
                'sessions',
                'password_reset_tokens',
                'users',
                'edu_personnel_roles',
                'edu_personnels',
                'core_roles',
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
