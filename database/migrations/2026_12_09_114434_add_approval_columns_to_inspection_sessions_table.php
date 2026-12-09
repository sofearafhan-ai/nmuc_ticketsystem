<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspection_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('inspection_sessions', 'checked_by')) {
                $table->unsignedBigInteger('checked_by')->nullable()->after('inspected_by');
            }
            if (!Schema::hasColumn('inspection_sessions', 'checked_at')) {
                $table->date('checked_at')->nullable()->after('checked_by');
            }
            if (!Schema::hasColumn('inspection_sessions', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('checked_at');
            }
            if (!Schema::hasColumn('inspection_sessions', 'verified_at')) {
                $table->date('verified_at')->nullable()->after('verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inspection_sessions', function (Blueprint $table) {
            $table->dropColumn(['checked_by', 'checked_at', 'verified_by', 'verified_at']);
        });
    }
};