<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Public portal / CMS. All relations are real foreign keys (the old migration declared
 * `->references()` on plain bigInteger columns, which never created a constraint).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('icons')->nullable();
            $table->string('url')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('portal_menus')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index(['parent_id', 'sort_order'], 'portal_menus_parent_sort_idx');
        });

        Schema::create('portal_social_media', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('url');
            $table->string('icon', 100);
            $table->boolean('is_published')->default(true);
            $this->audit($table);
        });

        Schema::create('portal_alumni_stories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('story');
            $table->unsignedSmallInteger('year');
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });

        Schema::create('portal_sections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description');
            $table->foreignId('portal_menu_id')->constrained('portal_menus')->cascadeOnDelete();
            $table->boolean('is_background')->default(true);
            $table->boolean('is_active')->default(true);
            $this->audit($table);

            $table->index('portal_menu_id', 'portal_sections_menu_idx');
        });

        Schema::create('portal_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 150);
            $table->string('color', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $this->audit($table);
        });
        $this->uniqueActive('portal_tags', 'portal_tags_slug_uq', 'slug');

        Schema::create('portal_news', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->string('thumbnail');
            $table->text('description'); // excerpt
            $table->string('slug');
            $table->boolean('is_published')->default(true);
            $table->boolean('is_carousel')->default(false);
            $this->audit($table);
        });
        $this->uniqueActive('portal_news', 'portal_news_slug_uq', 'slug');
        
        // Public listing: newest published first.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE INDEX portal_news_published_idx ON portal_news (created_at DESC) '
                    . 'WHERE is_published AND deleted_at IS NULL'
            );
        } else {
            DB::statement('CREATE INDEX portal_news_published_idx ON portal_news (is_published, deleted_at, created_at)');
        }

        Schema::create('portal_news_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_news_id')->constrained('portal_news')->cascadeOnDelete();
            $table->foreignId('portal_menu_id')->constrained('portal_menus')->cascadeOnDelete();
            $this->audit($table);

            $table->index('portal_menu_id', 'portal_news_cat_menu_idx');
        });
        $this->uniqueActive('portal_news_categories', 'portal_news_cat_uq', 'portal_news_id, portal_menu_id');

        Schema::create('portal_news_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_news_id')->constrained('portal_news')->cascadeOnDelete();
            $table->foreignId('portal_tag_id')->constrained('portal_tags')->cascadeOnDelete();
            $this->audit($table);

            $table->index('portal_tag_id', 'portal_news_tags_tag_idx');
        });
        $this->uniqueActive('portal_news_tags', 'portal_news_tags_uq', 'portal_news_id, portal_tag_id');

        Schema::create('portal_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_news_id')->constrained('portal_news')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('portal_comments')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('email', 150);
            $table->text('comment');
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['portal_news_id', 'created_at'], 'portal_comments_news_idx');
        });
        
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX portal_comments_parent_idx ON portal_comments (parent_id) WHERE parent_id IS NOT NULL');
        } else {
            DB::statement('CREATE INDEX portal_comments_parent_idx ON portal_comments (parent_id)');
        }
    }

    public function down(): void
    {
        foreach (
            [
                'portal_comments',
                'portal_news_tags',
                'portal_news_categories',
                'portal_news',
                'portal_tags',
                'portal_sections',
                'portal_alumni_stories',
                'portal_social_media',
                'portal_menus',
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
