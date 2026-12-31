<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_term_milestones', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 20)->unique();
            $table->string('title');
            $table->date('event_date')->nullable();
            $table->timestamps();
        });

        Schema::create('school_term_activities', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20);
            $table->string('title');
            $table->date('event_date');
            $table->timestamps();
        });

        $now = now();
        DB::table('school_term_milestones')->insert([
            ['slot' => 'start', 'title' => 'INICIO', 'event_date' => null, 'created_at' => $now, 'updated_at' => $now],
            ['slot' => 'exam1', 'title' => '1er EXAMEN', 'event_date' => null, 'created_at' => $now, 'updated_at' => $now],
            ['slot' => 'exam2', 'title' => '2do EXAMEN', 'event_date' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('school_term_activities');
        Schema::dropIfExists('school_term_milestones');
    }
};
