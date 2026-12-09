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
        Schema::table('fees_collections', function (Blueprint $table) {
            $table->string('account_number')->nullable()->after('cheque_no');
            $table->string('ifsc')->nullable()->after('account_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fees_collections', function (Blueprint $table) {
            $table->dropColumn(['account_number', 'ifsc']);
        });
    }
};
