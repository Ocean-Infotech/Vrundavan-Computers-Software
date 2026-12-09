<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_transaction', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_transaction', 't_from_by')) {
                $table->dropColumn('t_from_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_transaction', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_transaction', 't_from_by')) {
                $table->string('t_from_by')->nullable()->after('t_type');
            }
        });
    }
};
