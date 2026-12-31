<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;

/**
 * Zuordnung Produkt ↔ Kanal mit optionalem Kanalpreis (Cent, im Preismodus des
 * Kanals). Bestehende Produkte kommen in den Standardkanal, damit der bisherige
 * Shop unverändert bleibt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_channel_product', static function (Blueprint $table): void {
            $table->id();
            $table->string('channel_key', 32);
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->unsignedInteger('price')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'channel_key']);
            $table->index(['channel_key', 'product_id']);
        });

        $now = now();

        DB::table('shop_channel_product')->insertUsing(
            ['channel_key', 'product_id', 'created_at', 'updated_at'],
            DB::table('shop_products')->selectRaw('?, id, ?, ?', [app(ChannelRegistry::class)->default()->key, $now, $now]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_channel_product');
    }
};
