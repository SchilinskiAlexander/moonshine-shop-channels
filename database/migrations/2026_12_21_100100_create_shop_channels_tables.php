<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Freigabestatus je Kanal und Protokoll der Statuswechsel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_channels', static function (Blueprint $table): void {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('status', 16)->default('draft');
            $table->timestamp('released_at')->nullable();
            $table->unsignedBigInteger('released_by')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_channel_events', static function (Blueprint $table): void {
            $table->id();
            $table->string('channel_key', 32)->index();
            $table->string('from_status', 16);
            $table->string('to_status', 16);
            $table->unsignedBigInteger('moonshine_user_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_channel_events');
        Schema::dropIfExists('shop_channels');
    }
};
