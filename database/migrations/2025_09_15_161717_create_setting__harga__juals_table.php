<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting__harga__juals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('harga_jual_1', 255);
            $table->string('harga_jual_2', 255);
            $table->string('harga_jual_3', 255);
            $table->string('embalase_poin', 255);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('setting__harga__juals');
    }
};
