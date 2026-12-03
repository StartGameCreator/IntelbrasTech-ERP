<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sollar_acessos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parceiro_id')->constrained('sollar_parceiros');
            $t->string('tipo', 16);
            $t->string('digest', 64)->unique();
            $t->timestamp('expira_em')->index();
        });
        Schema::create('sollar_oportunidades', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parceiro_id')->constrained('sollar_parceiros');
            $t->uuid('chave');
            $t->foreignId('lead_id')->unique()->constrained('leads');
            $t->unique(['parceiro_id','chave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sollar_oportunidades');
        Schema::dropIfExists('sollar_acessos');
    }
};
