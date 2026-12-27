<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('steps', fn (Blueprint $t) => $t->foreignId('video_id')->nullable()->constrained('media'));
        Schema::table('media', function (Blueprint $t) {
            $t->string('source_id')->nullable();
            $t->string('scope')->nullable();
            $t->string('embed_status')->default('link');
            $t->date('valid_until')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->string('poster')->nullable();
        });
        Schema::table('versions', function (Blueprint $t) {
            $t->text('substitutions')->nullable();
            $t->text('finishing')->nullable();
        });
        Schema::create('controls', function (Blueprint $t) {
            $t->string('name')->primary();
            $t->boolean('enabled')->default(false);
        });
        Schema::create('erasures', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('account')->unique();
            $t->timestamp('requested');
            $t->timestamp('completed')->nullable();
            $t->timestamp('notified')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erasures');
        Schema::dropIfExists('controls');
        Schema::table('versions', fn (Blueprint $t) => $t->dropColumn(['substitutions', 'finishing']));
        Schema::table('media', fn (Blueprint $t) => $t->dropColumn(['source_id', 'scope', 'embed_status', 'valid_until', 'verified_at', 'poster']));
        Schema::table('steps', fn (Blueprint $t) => $t->dropConstrainedForeignId('video_id'));
    }
};
