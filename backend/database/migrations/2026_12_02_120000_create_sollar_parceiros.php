<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sollar_canais', function (Blueprint $table) {
            $table->foreignId('empresa_id')->primary()->constrained('empresas');
            $table->foreignId('pipeline_id')->unique()->constrained('pipelines');
        });
        Schema::create('sollar_parceiros', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('empresa_id')->constrained('empresas');
            $table->foreignId('lead_id')->unique()->constrained('leads');
            $table->string('documento_hash', 64);
            $table->text('documento');
            $table->string('perfil', 60);
            $table->string('regiao', 120);
            $table->string('status', 40);
            $table->string('versao_termos', 30);
            $table->timestamp('aceite_em');
            $table->timestamps();
            $table->unique(['empresa_id', 'documento_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sollar_parceiros');
        Schema::dropIfExists('sollar_canais');
    }
};
