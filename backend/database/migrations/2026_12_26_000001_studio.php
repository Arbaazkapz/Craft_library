<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['learner', 'owner', 'editor', 'rights', 'reviewer', 'media', 'support'])->default('learner');
            $t->jsonb('preferences')->nullable();
            $t->timestamp('deletion_requested_at')->nullable();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('craft')->unique();
        });
        Schema::create('subcategories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('name');
            $t->unique(['category_id', 'name']);
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->boolean('foundation')->default(false);
            $t->timestamps();
        });
        Schema::create('creators', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('contact')->nullable();
            $t->text('credit');
            $t->string('profile')->nullable();
        });
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('creator_id')->constrained();
            $t->string('kind');
            $t->string('path', 512);
            $t->string('digest')->nullable();
            $t->text('evidence');
            $t->string('status');
            $t->string('alt');
            $t->timestamps();
        });
        Schema::create('versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained();
            $t->integer('revision');
            $t->unique(['project_id', 'revision']);
            $t->foreignId('subcategory_id')->constrained();
            $t->foreignId('author')->nullable()->constrained('users');
            $t->foreignId('creator_id')->nullable()->constrained();
            $t->string('title')->index();
            $t->string('state')->default('needs_content')->index();
            foreach (['description', 'outcome', 'safety', 'dimensions', 'troubleshooting', 'notice'] as $k) {
                $t->text($k)->nullable();
            }
            $t->string('difficulty')->nullable();
            $t->integer('minutes')->nullable();
            $t->foreignId('cover')->nullable()->constrained('media');
            $t->foreignId('video')->nullable()->constrained('media');
            $t->boolean('offline')->default(false);
            $t->boolean('paid')->default(false);
            $t->date('expires')->nullable();
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamps();
        });
        foreach (['materials', 'steps', 'reviews', 'guides'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                $t->foreignId('version_id')->constrained()->index();
                switch ($name) {
                    case 'materials':$t->string('name');
                        $t->string('quantity');
                        $t->string('unit');
                        $t->boolean('tool');
                        break;
                    case 'steps':$t->integer('position');
                        $t->unique(['version_id', 'position']);
                        $t->text('instruction');
                        $t->foreignId('image')->nullable()->constrained('media');
                        $t->jsonb('details');
                        break;
                    case 'reviews':$t->foreignId('reviewer')->constrained('users');
                        $t->string('action');
                        $t->text('notes');
                        $t->date('tested_on')->nullable();
                        $t->text('materials_used')->nullable();
                        $t->timestamps();
                        break;
                    case 'guides':$t->unique('version_id');
                        $t->string('sku')->unique();
                        $t->string('path');
                        $t->string('digest');
                        $t->timestamp('approved_at')->nullable();
                        $t->timestamps();
                        break;
                }
            });
        }
        Schema::create('library', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('version_id')->constrained();
            $t->unique(['user_id', 'version_id']);
            $t->boolean('saved');
            $t->boolean('downloaded');
            $t->integer('cursor');
            $t->jsonb('done');
            $t->jsonb('counters');
            $t->integer('serial');
            $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('guide_id')->constrained();
            $t->string('digest')->unique();
            $t->text('token');
            $t->string('state');
            $t->timestamps();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('event');
            $t->date('day');
            $t->unsignedBigInteger('count');
            $t->unique(['event', 'day']);
        });
        Schema::create('audit', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor')->constrained('users');
            $t->string('action');
            $t->string('subject');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (explode(' ', 'audit events purchases library guides reviews steps materials versions media creators projects subcategories categories') as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'preferences', 'deletion_requested_at']));
    }
};
