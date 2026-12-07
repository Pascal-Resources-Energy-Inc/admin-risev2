<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateClientContractAttachmentsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('client_contract_attachments')) {
            Schema::create('client_contract_attachments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('client_id')->index();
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
        Schema::dropIfExists('client_contract_attachments');
    }
}
