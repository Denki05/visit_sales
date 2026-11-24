<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVlVisitPhotosTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('vl_visit_photos')) {
            return;
        }

        Schema::create('vl_visit_photos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('visit_id')->index();

            $table->string('file', 255);

            $table->decimal('gps_latitude', 10, 7)->nullable();
            $table->decimal('gps_longitude', 10, 7)->nullable();
            $table->timestamp('taken_at')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('vl_visit_photos');
    }
}
