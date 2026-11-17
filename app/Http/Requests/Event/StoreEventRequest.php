<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->isOrganizer() || $this->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'venue_id' => ['required', 'exists:venues,id'],
            'description' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:2048'],
            'start_time' => ['required', 'date', 'after:now'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'doors_open_at' => ['nullable', 'date', 'before_or_equal:start_time'],
            'status' => ['required', 'in:draft,published'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.name' => ['required', 'string', 'max:100'],
            'sections.*.price' => ['required', 'numeric', 'min:0'],
            'sections.*.rows' => ['required', 'integer', 'min:1', 'max:20'],
            'sections.*.seats_per_row' => ['required', 'integer', 'min:1', 'max:30'],
            'sections.*.color_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre de l\'événement est obligatoire.',
            'category_id.required' => 'Veuillez sélectionner une catégorie.',
            'venue_id.required' => 'Veuillez sélectionner un lieu.',
            'description.required' => 'La description est obligatoire.',
            'image.max' => 'L\'image ne doit pas dépasser 2 Mo.',
            'image.mimes' => 'Formats acceptés pour l\'affiche : JPEG, PNG, WEBP.',
            'start_time.after' => 'La date de début doit être dans le futur.',
            'end_time.after' => 'La date de fin doit être postérieure à la date de début.',
            'sections.required' => 'Vous devez définir au moins une zone de places.',
            'sections.*.name.required' => 'Le nom de la zone est obligatoire.',
            'sections.*.price.required' => 'Le prix de la zone est obligatoire.',
        ];
    }
}
