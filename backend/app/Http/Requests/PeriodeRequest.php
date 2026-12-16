<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'debut' => ['nullable', 'date', 'required_with:fin'],
            'fin' => ['nullable', 'date', 'required_with:debut', 'after:debut'],
        ];
    }

    public function attributes(): array
    {
        return ['debut' => 'la date de départ', 'fin' => 'la date de retour'];
    }
}
