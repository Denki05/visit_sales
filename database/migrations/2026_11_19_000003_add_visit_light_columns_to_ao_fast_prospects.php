<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda asal-usul draft prospek agar AO bisa menampilkan laporan Visit Light.
 * Kolom lama tidak diubah; kode AO yang sudah ada tetap berjalan.
 */
class AddVisitLightColumnsToAoFastProspects extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('ao_fast_prospects')) {
            return;
        }

        Schema::table('ao_fast_prospects', function (Blueprint $table) {
            if (!Schema::hasColumn('ao_fast_prospects', 'source')) {
                $table->string('source', 20)->default('AO')->after('status');
            }

            if (!Schema::hasColumn('ao_fast_prospects', 'visit_id')) {
                $table->unsignedBigInteger('visit_id')->nullable()->after('source');
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('ao_fast_prospects')) {
            return;
        }

        Schema::table('ao_fast_prospects', function (Blueprint $table) {
            if (Schema::hasColumn('ao_fast_prospects', 'visit_id')) {
                $table->dropColumn('visit_id');
            }

            if (Schema::hasColumn('ao_fast_prospects', 'source')) {
                $table->dropColumn('source');
            }
        });
    }
}
