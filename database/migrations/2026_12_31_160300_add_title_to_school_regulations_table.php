<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_regulations', function (Blueprint $table) {
            $table->string('title')->default('')->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('school_regulations', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
