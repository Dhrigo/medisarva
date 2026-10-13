<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_group_labs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique('group_lab_nama_uq');
            $table->timestamps();
        });

        Schema::create('master_group_pemeriksaans', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            // Bidang pemeriksaan seperti kimia, hematologi, serologi.
            $table->string('bidang', 60)->nullable();
            $table->timestamps();

            $table->unique('nama', 'group_pemeriksaan_nama_uq');
        });

        Schema::create('master_group_tindakan_labs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')
                ->constrained('master_group_labs')
                ->cascadeOnDelete();
            $table->foreignId('parameter_id')
                ->constrained('lab_parameters')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            // Satu parameter hanya boleh muncul satu kali dalam satu group.
            $table->unique(['group_id', 'parameter_id'], 'group_tindakan_lab_uq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_group_tindakan_labs');
        Schema::dropIfExists('master_group_pemeriksaans');
        Schema::dropIfExists('master_group_labs');
    }
};
