<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('other_software', function (Blueprint $table) {
            $table->string('file_url', 2048)->nullable()->after('file_size');
        });
    }

    public function down(): void
    {
        Schema::table('other_software', function (Blueprint $table) {
            $table->dropColumn('file_url');
        });
    }
};
