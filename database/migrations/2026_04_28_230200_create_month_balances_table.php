<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('month_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('month_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->decimal('starting_balance', 15, 2)->default(0);
            $table->decimal('actual_balance', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['month_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('month_balances');
    }
};
