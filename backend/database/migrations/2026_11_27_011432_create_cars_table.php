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
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('make');
            $table->string('model');
            $table->string('variant')->nullable();
            $table->unsignedSmallInteger('year');
            $table->string('registration')->nullable();
            $table->unsignedInteger('mileage');
            $table->string('fuel_type');
            $table->string('transmission');
            $table->string('body_type')->nullable();
            $table->string('colour')->nullable();
            $table->unsignedInteger('engine_size_cc')->nullable();
            $table->unsignedTinyInteger('doors')->nullable();
            $table->unsignedTinyInteger('seats')->nullable();
            $table->unsignedTinyInteger('previous_owners')->nullable();
            $table->unsignedTinyInteger('keys')->nullable();
            $table->date('mot_expiry')->nullable();
            $table->string('service_history')->nullable();
            $table->string('road_tax')->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('was_price')->nullable();
            $table->string('badge')->nullable();
            $table->string('status')->default('available');
            $table->boolean('is_featured')->default(false);
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->json('images')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'price']);
            $table->index('make');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
