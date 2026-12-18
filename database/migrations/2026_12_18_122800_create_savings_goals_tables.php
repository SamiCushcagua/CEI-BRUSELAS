<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('target_amount', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('savings_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('savings_goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('amount', 12, 2);
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['savings_goal_id', 'year', 'month']);
        });

        if (Schema::hasTable('protemplo_goals')) {
            $oldGoals = DB::table('protemplo_goals')->orderBy('id')->get();
            $idMap = [];

            foreach ($oldGoals as $old) {
                $newId = DB::table('savings_goals')->insertGetId([
                    'title' => $old->title ?: 'Protemplo',
                    'description' => $old->description,
                    'target_amount' => $old->target_amount,
                    'is_active' => (bool) $old->is_active,
                    'created_at' => $old->created_at,
                    'updated_at' => $old->updated_at,
                ]);
                $idMap[(int) $old->id] = $newId;
            }

            if (Schema::hasTable('protemplo_contributions') && $idMap !== []) {
                $defaultGoalId = reset($idMap);
                $oldRows = DB::table('protemplo_contributions')->orderBy('id')->get();
                foreach ($oldRows as $row) {
                    DB::table('savings_contributions')->insert([
                        'savings_goal_id' => $defaultGoalId,
                        'year' => $row->year,
                        'month' => $row->month,
                        'amount' => $row->amount,
                        'note' => $row->note,
                        'created_by' => $row->created_by,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            Schema::dropIfExists('protemplo_contributions');
            Schema::dropIfExists('protemplo_goals');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_contributions');
        Schema::dropIfExists('savings_goals');
    }
};
