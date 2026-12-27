<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learner_links', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 10);
            $t->char('digest', 64)->unique();
            $t->timestamp('expires');
            $t->primary(['user_id', 'purpose']);
        });
        Schema::create('voided_receipts', function (Blueprint $t) {
            $t->char('digest', 64)->primary();
            $t->timestamp('received');
        });
        Schema::create('picker_imports', function (Blueprint $t) {
            $t->char('digest', 64)->primary();
            $t->timestamp('received');
        });
        Schema::table('media', fn (Blueprint $t) => $t->timestamp('withdrawn_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('media', fn (Blueprint $t) => $t->dropColumn('withdrawn_at'));
        foreach (['learner_links', 'voided_receipts', 'picker_imports'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
