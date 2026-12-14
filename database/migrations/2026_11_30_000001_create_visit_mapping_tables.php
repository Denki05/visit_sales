<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVisitMappingTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('vl_user_places')) {
            Schema::create('vl_user_places', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('username', 100)->index();
                $table->string('kind', 10);
                $table->string('label', 100)->nullable();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->timestamps();

                $table->unique(['username', 'kind']);
            });
        }

        if (!Schema::hasTable('vl_customer_geo')) {
            Schema::create('vl_customer_geo', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('customer_id', 50)->index();
                $table->string('customer_name', 255)->nullable();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->decimal('accuracy', 8, 2)->nullable();
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('trust_score')->nullable();
                $table->unsignedBigInteger('visit_id')->nullable();
                $table->string('proposed_by', 100)->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vl_visit_plans')) {
            Schema::create('vl_visit_plans', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('username', 100)->index();
                $table->string('ao_pic', 100)->index();
                $table->date('plan_date')->index();
                $table->string('mode', 10)->default('terarah');
                $table->string('start_kind', 10)->default('office');
                $table->string('start_label', 100)->nullable();
                $table->decimal('start_lat', 10, 7)->nullable();
                $table->decimal('start_lng', 10, 7)->nullable();
                $table->string('status', 10)->default('active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vl_visit_plan_items')) {
            Schema::create('vl_visit_plan_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('plan_id')->index();
                $table->unsignedSmallInteger('position');
                $table->string('customer_id', 50);
                $table->string('customer_name', 255);
                $table->string('address', 255)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('status', 10)->default('pending');
                $table->unsignedBigInteger('visit_id')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('vl_visits', function (Blueprint $table) {
            if (!Schema::hasColumn('vl_visits', 'plan_item_id')) {
                $table->unsignedBigInteger('plan_item_id')->nullable()->after('ao_fast_prospect_id');
            }
            if (!Schema::hasColumn('vl_visits', 'visit_mode')) {
                $table->string('visit_mode', 12)->nullable()->after('plan_item_id');
            }
            if (!Schema::hasColumn('vl_visits', 'is_extra')) {
                $table->boolean('is_extra')->default(false)->after('visit_mode');
            }
            if (!Schema::hasColumn('vl_visits', 'trust_score')) {
                $table->unsignedSmallInteger('trust_score')->nullable()->after('is_extra');
            }
            if (!Schema::hasColumn('vl_visits', 'trust_level')) {
                $table->string('trust_level', 10)->nullable()->after('trust_score');
            }
            if (!Schema::hasColumn('vl_visits', 'trust_flags')) {
                $table->text('trust_flags')->nullable()->after('trust_level');
            }
            if (!Schema::hasColumn('vl_visits', 'distance_to_customer')) {
                $table->unsignedInteger('distance_to_customer')->nullable()->after('trust_flags');
            }
            if (!Schema::hasColumn('vl_visits', 'gps_samples')) {
                $table->text('gps_samples')->nullable()->after('distance_to_customer');
            }
        });
    }

    public function down()
    {
        Schema::table('vl_visits', function (Blueprint $table) {
            foreach (['plan_item_id', 'visit_mode', 'is_extra', 'trust_score', 'trust_level', 'trust_flags', 'distance_to_customer', 'gps_samples'] as $col) {
                if (Schema::hasColumn('vl_visits', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('vl_visit_plan_items');
        Schema::dropIfExists('vl_visit_plans');
        Schema::dropIfExists('vl_customer_geo');
        Schema::dropIfExists('vl_user_places');
    }
}
