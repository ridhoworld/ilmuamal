<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insight_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('practiced_date');
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['insight_id', 'practiced_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_logs');
    }
};

