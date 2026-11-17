<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class HoldSeatsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seat_ids' => ['required', 'array', 'min:1', 'max:6'],
            'seat_ids.*' => ['required', 'integer', 'exists:seats,id'],
        ];
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seat_ids.required' => 'Veuillez sélectionner au moins un siège.',
            'seat_ids.array' => 'La sélection des sièges doit être un tableau.',
            'seat_ids.min' => 'Vous devez sélectionner au moins 1 siège.',
            'seat_ids.max' => 'Vous ne pouvez pas réserver plus de 6 sièges par commande.',
            'seat_ids.*.exists' => 'Un ou plusieurs sièges sélectionnés n\'existent pas.',
        ];
    }
}
