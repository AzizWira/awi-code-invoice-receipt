<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('testimonial_watermarks', function (Blueprint $table) {
            $table->unsignedTinyInteger('opacity')->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('testimonial_watermarks', function (Blueprint $table) {
            $table->dropColumn('opacity');
        });
    }
};
