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
        Schema::create('blood_camps', function (Blueprint $table) {
            $table->id();
            $table->string('source')->default('eRaktKosh');
            $table->string('source_camp_id')->unique();
            $table->string('camp_name');
            $table->date('camp_date');
            $table->string('camp_time')->nullable();
            $table->text('venue');
            $table->string('state');
            $table->string('district');
            $table->string('contact_number')->nullable();
            $table->string('blood_bank');
            $table->string('organizer')->nullable();
            $table->text('register_link')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_camps');
    }
};
