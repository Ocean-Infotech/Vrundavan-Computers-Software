<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_transaction', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_transaction', 't_linked_id')) {
                $table->unsignedBigInteger('t_linked_id')->nullable()->after('t_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_transaction', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_transaction', 't_linked_id')) {
                $table->dropColumn('t_linked_id');
            }
        });
    }
};
