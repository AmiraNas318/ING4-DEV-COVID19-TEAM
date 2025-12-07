<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('diagnostic_result', function (Blueprint $table) {
            if (! Schema::hasColumn('diagnostic_result', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('reported_by');
                $table->foreign('created_by')->references('id')->on('medical_staff')->nullOnDelete();
            }
        });

        DB::statement('UPDATE diagnostic_result SET created_by = reported_by WHERE created_by IS NULL');

        $indexName = 'diagnostic_result_created_by_created_at_idx';
        DB::statement("CREATE INDEX {$indexName} ON diagnostic_result (created_by, created_at DESC)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexName = 'diagnostic_result_created_by_created_at_idx';
        $driver = DB::getDriverName();
        $dropStatement = $driver === 'pgsql'
            ? "DROP INDEX IF EXISTS {$indexName}"
            : "DROP INDEX {$indexName} ON diagnostic_result";
        DB::statement($dropStatement);

        Schema::table('diagnostic_result', function (Blueprint $table) {
            if (Schema::hasColumn('diagnostic_result', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
        });
    }
};
