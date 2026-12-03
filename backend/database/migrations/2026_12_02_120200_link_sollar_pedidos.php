<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sollar_parceiros', fn(Blueprint $t) => $t->foreignId('tabela_preco_id')->nullable()->constrained('tabelas_preco')->nullOnDelete());
        Schema::table('sollar_oportunidades', fn(Blueprint $t) => $t->foreignId('pedido_id')->nullable()->unique()->constrained('pedidos'));
    }

    public function down(): void
    {
        Schema::table('sollar_oportunidades', fn(Blueprint $t) => $t->dropConstrainedForeignId('pedido_id'));
        Schema::table('sollar_parceiros', fn(Blueprint $t) => $t->dropConstrainedForeignId('tabela_preco_id'));
    }
};
