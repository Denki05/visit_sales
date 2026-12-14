<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceToVisitPlanItems extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('vl_visit_plan_items', 'source')) {
            Schema::table('vl_visit_plan_items', function (Blueprint $table) {
                $table->string('source', 12)->default('existing')->after('customer_name');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('vl_visit_plan_items', 'source')) {
            Schema::table('vl_visit_plan_items', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
}
