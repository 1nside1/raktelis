<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which blocks the homepage shows, and in what order.
        Schema::create('home_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique(); // also the address of its content: /api/home/blocks/{type}
            $table->string('title');
            $table->string('link')->nullable(); // for "Show all". Without one, the page shows no link
            $table->integer('position');
            $table->boolean('is_active')->default(true);
        });

        // The content of the "banner" block.
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image_url')->nullable(); // without one, the page draws a background
            $table->string('link');
            $table->integer('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('home_blocks');
    }
};
