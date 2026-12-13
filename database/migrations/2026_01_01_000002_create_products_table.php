<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('kode_sku', 32)->unique();
            $table->string('nama');
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->decimal('harga', 12, 2)->default(0);
            $table->string('satuan', 32);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(5);
            $table->string('foto_url')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'nama']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
