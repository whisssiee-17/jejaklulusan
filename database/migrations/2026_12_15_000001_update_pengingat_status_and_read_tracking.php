<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengingat_survei', function (Blueprint $t) {
            $t->string('status_wa', 20)->default('tanpa_token')->after('status');
            $t->timestamp('dibaca_at')->nullable()->after('status_wa');
        });

        DB::table('pengingat_survei')
            ->where('status', 'antre')
            ->update(['status' => 'terkirim']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengingat_survei MODIFY COLUMN status ENUM('terkirim', 'terbaca', 'gagal') NOT NULL DEFAULT 'terkirim'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengingat_survei MODIFY COLUMN status ENUM('antre', 'terkirim', 'gagal') NOT NULL DEFAULT 'antre'");
        }

        DB::table('pengingat_survei')
            ->where('status', 'terbaca')
            ->update(['status' => 'terkirim']);

        Schema::table('pengingat_survei', function (Blueprint $t) {
            $t->dropColumn(['status_wa', 'dibaca_at']);
        });
    }
};
