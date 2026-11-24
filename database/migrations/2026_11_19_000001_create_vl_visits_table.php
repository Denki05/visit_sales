<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVlVisitsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('vl_visits')) {
            return;
        }

        Schema::create('vl_visits', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('customer_id', 50)->nullable();
            $table->string('customer_name', 255);
            $table->string('customer_source', 20)->default('existing');

            $table->unsignedBigInteger('ao_fast_prospect_id')->nullable();
            $table->string('ao_pic', 100)->index();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('username', 100);

            $table->date('visit_date')->index();
            $table->text('note')->nullable();

            $table->decimal('gps_latitude', 10, 7)->nullable();
            $table->decimal('gps_longitude', 10, 7)->nullable();
            $table->decimal('gps_accuracy', 8, 2)->nullable();

            $table->string('status', 20)->default('draft');
            $table->timestamp('submitted_to_ao_at')->nullable();

            $table->timestamps();

            $table->index('customer_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vl_visits');
    }
}
