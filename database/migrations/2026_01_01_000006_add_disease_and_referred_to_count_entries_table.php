<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('count_entries', function (Blueprint $table) {
            $table->string('disease', 60)->nullable()->after('delta');
            $table->boolean('is_referred')->default(false)->after('disease');
        });
    }

    public function down(): void
    {
        Schema::table('count_entries', function (Blueprint $table) {
            $table->dropColumn(['disease', 'is_referred']);
        });
    }
};
