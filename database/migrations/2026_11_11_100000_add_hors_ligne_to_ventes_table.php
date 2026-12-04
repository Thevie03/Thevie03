<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('ventes', function (Blueprint $table) {
            $table->string('uuid_hors_ligne', 36)->nullable()->unique();
            $table->string('numero_provisoire', 20)->nullable();
            $table->boolean('a_verifier')->default(false);
            $table->json('motifs_verification')->nullable();
            $table->foreignId('verifiee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verifiee_le')->nullable();
        });
    }

    public function down()
    {
        Schema::table('ventes', function (Blueprint $table) {
            $table->dropForeign(['verifiee_par']);
            $table->dropUnique(['uuid_hors_ligne']);
            $table->dropColumn([
                'uuid_hors_ligne',
                'numero_provisoire',
                'a_verifier',
                'motifs_verification',
                'verifiee_par',
                'verifiee_le',
            ]);
        });
    }
};
