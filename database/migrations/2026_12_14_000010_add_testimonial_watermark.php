<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->boolean('show_watermark')->default(true);
        });

        Schema::create('testimonial_watermarks', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->mediumText('image');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonial_watermarks');
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn('show_watermark');
        });
    }
};
