<?php

namespace App\Http\Requests\Sollar;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CadastroParceiroRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        foreach (['documento', 'telefone'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => preg_replace('/[.()\s\/-]/', '', $this->input($campo))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:180',
            'empresa_nome' => 'nullable|string|max:180',
            'email' => 'required|email|max:150',
            'telefone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'documento' => ['required', 'regex:/^(?:[0-9]{11}|[0-9]{14})$/'],
            'perfil' => ['required', Rule::in(['Integrador solar','Instalador fotovoltaico','Revendedor','Engenheiro','Eletricista','Vendedor autônomo','Representante comercial','Empresa de engenharia','Distribuidor parceiro'])],
            'regiao' => 'required|string|max:120',
            'campanha' => 'nullable|string|max:120',
            'consentimento' => 'required|accepted',
        ];
    }
}
