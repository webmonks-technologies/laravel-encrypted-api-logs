<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::connection(config('api-logs.connection'))->create(config('api-logs.table'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('direction', 8);
            $table->string('method', 10);
            $table->string('url', 2048);
            $table->unsignedSmallInteger('status')->nullable()->index();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('user_id', 64)->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->longText('request')->nullable();
            $table->longText('response')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::connection(config('api-logs.connection'))->dropIfExists(config('api-logs.table'));
    }
};
