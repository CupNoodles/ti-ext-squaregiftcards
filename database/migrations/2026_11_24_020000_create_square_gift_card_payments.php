<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cupnoodles_square_gift_card_payments', function(Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_id')->index();
            $table->string('payment_id', 64)->unique();
            $table->decimal('amount', 15, 4);
            $table->string('currency', 3);
            $table->string('card_last4', 4)->nullable();
            $table->string('status', 16)->index();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cupnoodles_square_gift_card_payments');
    }
};
