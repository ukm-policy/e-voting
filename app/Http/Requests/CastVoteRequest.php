<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CastVoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'candidate_id' => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'uuid'],
            'ballot_epoch' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'candidate_id.required' => 'Pilihan kandidat tidak valid.',
            'candidate_id.integer' => 'Pilihan kandidat tidak valid.',
            'request_id.required' => 'Identitas permintaan suara tidak valid.',
            'request_id.uuid' => 'Format identitas permintaan suara tidak valid.',
            'ballot_epoch.required' => 'Status sesi pemilihan tidak valid.',
            'ballot_epoch.integer' => 'Status sesi pemilihan tidak valid.',
        ];
    }
}
