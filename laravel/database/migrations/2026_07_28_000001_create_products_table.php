<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name_en', 120);
            $table->string('category', 60)->nullable();
            $table->enum('base_unit', ['g', 'ml', 'pc', 'pk']);
            $table->decimal('package_size', 10, 3)->unsigned()->nullable();
            $table->decimal('price_bdt', 10, 2)->unsigned();
            $table->enum('price_unit', ['g', 'kg', 'ml', 'L', 'pc', 'pk']);
            $table->date('last_updated_at');
            $table->string('source_note', 255)->nullable();
            $table->timestamps();

            $table->unique('name_en');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
