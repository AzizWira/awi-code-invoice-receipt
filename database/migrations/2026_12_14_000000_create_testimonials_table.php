<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->string('route_key', 20)->unique();
            $table->string('service_label');
            $table->string('title', 180)->nullable();
            $table->text('description')->nullable();
            $table->boolean('use_project_title')->default(false);
            $table->boolean('use_project_description')->default(false);
            $table->longText('photo');
            $table->mediumText('thumbnail');
            $table->unsignedSmallInteger('photo_width');
            $table->unsignedSmallInteger('photo_height');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
