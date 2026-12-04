<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $t) {
            $t->json('setores_colaborador')->nullable();
        });
        Schema::create('setor_anotacoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('empresa_id')->constrained('empresas');
            $t->foreignId('usuario_id')->constrained('usuarios');
            $t->string('setor', 30);
            $t->text('texto');
            $t->timestamp('created_at');
            $t->index(['empresa_id','setor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setor_anotacoes');
        Schema::table('usuarios', fn (Blueprint $t) => $t->dropColumn('setores_colaborador'));
    }
};
