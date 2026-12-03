<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><title>Proposta comercial</title>
<style>body{font:13px DejaVu Sans,sans-serif;color:#142d26;margin:36px}h1{color:#087643}table{width:100%;border-collapse:collapse}td,th{padding:9px;text-align:left;border-bottom:1px solid #ddd}small{color:#46544b}</style></head><body>
<strong>{{ $dados['integrador'] }}</strong><h1>Proposta comercial</h1>
<p>Preparada para {{ $dados['cliente'] }}</p><h2>{{ $dados['titulo'] }}</h2>
@if(!empty($dados['dimensionamento']))
<h3>Pré-dimensionamento do projeto</h3>
<p>Potência estimada de {{ number_format($dados['dimensionamento']['kwp'],2,',','.') }} kWp.
Geração média estimada de {{ number_format($dados['dimensionamento']['mensal_kwh'],1,',','.') }} kWh/mês.
Configuração elétrica sujeita à validação profissional.</p>
@endif
@if(count($dados['itens']))
<table><thead><tr><th>Equipamento</th><th>Quantidade</th></tr></thead><tbody>
@foreach($dados['itens'] as $item)<tr><td>{{ $item['descricao'] }}</td><td>{{ (float)$item['quantidade'] }}</td></tr>@endforeach
</tbody></table>@endif
<h2>Investimento de R$ {{ number_format((float)$proposta->preco_final,2,',','.') }}</h2>
<p>{{ $proposta->condicoes }}</p><p>Validade até {{ date('d/m/Y',strtotime($proposta->validade)) }}</p>
<small>Proposta {{ $proposta->uuid }}</small></body></html>
