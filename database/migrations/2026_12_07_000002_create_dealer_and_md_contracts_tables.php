<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDealerAndMdContractsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('dealer_contracts')) {
            Schema::create('dealer_contracts', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('dealer_id')->index();
                $table->string('original_name');
                $table->string('file_path');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedInteger('file_size')->default(0);
                $table->unsignedInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('md_contracts')) {
            Schema::create('md_contracts', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('mega_dealer_id')->index();
                $table->string('original_name');
                $table->string('file_path');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedInteger('file_size')->default(0);
                $table->unsignedInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('md_contracts');
        Schema::dropIfExists('dealer_contracts');
    }
}
