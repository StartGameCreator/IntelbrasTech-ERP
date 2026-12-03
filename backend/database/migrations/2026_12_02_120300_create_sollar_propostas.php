<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sollar_clientes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parceiro_id')->constrained('sollar_parceiros');
            $t->uuid('uuid')->unique();
            $t->string('nome',180);
            $t->text('email');
            $t->string('email_hash',64);
            $t->timestamps();
            $t->unique(['parceiro_id','email_hash']);
        });
        Schema::create('sollar_propostas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('sollar_clientes');
            $t->foreignId('oportunidade_id')->constrained('sollar_oportunidades');
            $t->uuid('uuid')->unique();
            $t->decimal('preco_final',15,2);
            $t->date('validade');
            $t->string('condicoes',500);
            $t->json('conteudo');
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('sollar_propostas');
        Schema::dropIfExists('sollar_clientes');
    }
};
