<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission', function (Blueprint $table) {
            if (!Schema::hasColumn('admission', 'skip_otp_verify')) {
                $table->boolean('skip_otp_verify')->default(false)->after('status');
            }
        });

        if (Schema::hasColumn('admission', 'skip_otp_verify')) {
            DB::table('admission')->where('id', 61)->update(['skip_otp_verify' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('admission', function (Blueprint $table) {
            if (Schema::hasColumn('admission', 'skip_otp_verify')) {
                $table->dropColumn('skip_otp_verify');
            }
        });
    }
};
