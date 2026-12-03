<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Google Drive integration. Job status: pending | uploading | success | failed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150)->nullable()->unique('google_tokens_email_uq');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('google_drive_files', function (Blueprint $table) {
            $table->id();
            $table->string('google_file_id', 100)->unique('google_drive_files_gid_uq');
            $table->string('folder')->nullable();
            $table->string('filename');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->text('web_view_link')->nullable();
            $table->text('web_content_link')->nullable();
            $table->timestamps();
        });

        Schema::create('google_drive_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('file_path', 500);
            $table->string('folder')->nullable();
            $table->enum('status', ['pending', 'uploading', 'success', 'failed'])->default('pending');
            $table->text('error')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        // Finished jobs pile up forever; index only the ones the worker still cares about.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE INDEX google_drive_jobs_open_idx ON google_drive_jobs (status, id) WHERE status <> 'success'"
            );
        } else {
            DB::statement("CREATE INDEX google_drive_jobs_open_idx ON google_drive_jobs (status, id)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('google_drive_jobs');
        Schema::dropIfExists('google_drive_files');
        Schema::dropIfExists('google_tokens');
    }
};
