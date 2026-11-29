<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gadget_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('threshold_price');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['gadget_id', 'threshold_price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
    }
};
