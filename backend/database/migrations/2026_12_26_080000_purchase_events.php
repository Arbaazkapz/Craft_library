<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_events', function (Blueprint $t) {
            $t->id();
            $t->string('message')->unique();
            $t->foreignId('purchase_id')->nullable()->constrained();
            $t->string('result');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_events');
    }
};
