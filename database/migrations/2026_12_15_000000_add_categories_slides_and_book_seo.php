<?php

use App\Models\Category;
use App\Models\Slide;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-managed categories and home page slides, SEO fields on books, and
 * a record of old book addresses so renamed books keep their links.
 * The new tables start with what the website showed before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);                    // board | section | class | subject | type
            $table->string('name', 80);                    // the value saved on books and used in links; never changes
            $table->string('label', 80)->nullable();       // shown on the website when filled
            $table->string('note', 160)->nullable();       // small line under a section in the menu
            $table->text('intro')->nullable();             // text at the top of the category page
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'name']);
        });

        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow', 80)->nullable();
            $table->string('title', 160);                  // *stars* mark the highlighted words, a new line starts a new line
            $table->string('text', 320)->nullable();
            $table->string('image');
            $table->string('button_label', 40)->nullable();
            $table->string('button_url')->nullable();
            $table->string('button2_label', 40)->nullable();
            $table->string('button2_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('books', function (Blueprint $table) {
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('image_alt', 160)->nullable();
            $table->string('share_image')->nullable();
        });

        Schema::create('book_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug')->unique();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        $add = function (string $kind, string $name, ?string $label = null, ?string $note = null) use (&$rows, $now) {
            $rows[] = ['kind' => $kind, 'name' => $name, 'label' => $label, 'note' => $note,
                'sort_order' => count($rows) + 1, 'created_at' => $now, 'updated_at' => $now];
        };
        foreach (config('catalog.boards') as $name) {
            $add('board', $name);
        }
        foreach (config('catalog.sections') as $name => $section) {
            $add('section', $name, $section['label'], $section['note']);
        }
        foreach (config('catalog.classes') as $name) {
            $add('class', $name, is_numeric($name) ? 'Grade '.$name : null);
        }
        foreach (config('catalog.book_types') as $name) {
            $add('type', $name);
        }
        foreach (DB::table('books')->distinct()->orderBy('subject_filter')->pluck('subject_filter') as $name) {
            $add('subject', $name);
        }
        DB::table('categories')->insert($rows);

        DB::table('slides')->insert([...Slide::DEFAULT, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now]);

        Category::flush();
    }

    public function down(): void
    {
        Schema::dropIfExists('book_redirects');
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['seo_title', 'seo_description', 'image_alt', 'share_image']);
        });
        Schema::dropIfExists('slides');
        Schema::dropIfExists('categories');
        Category::flush();
    }
};
