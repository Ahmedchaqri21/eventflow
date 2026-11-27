<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $event = $this->route('event');
        return $this->user()->can('update', $event);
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
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'doors_open_at' => ['nullable', 'date', 'before_or_equal:start_time'],
            'status' => ['required', 'in:draft,published,completed,cancelled'],
        ];
    }

    /**
     * Configure the validator instance with sport venue constraint.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('category_id') && $this->filled('venue_id')) {
                $category = \App\Models\Category::find($this->category_id);
                if ($category && in_array(strtolower($category->slug ?? ''), ['sports', 'sport'])) {
                    $venue = \App\Models\Venue::find($this->venue_id);
                    $allowed = [
                        'Complexe Sportif Mohammed V',
                        'Complexe Sportif Prince Moulay Abdellah',
                    ];
                    if (!$venue || !in_array($venue->name, $allowed)) {
                        $validator->errors()->add(
                            'venue_id',
                            'Pour les événements sportifs, seuls les stades Complexe Sportif Mohammed V (Casablanca) et Complexe Sportif Prince Moulay Abdellah (Rabat) sont autorisés.'
                        );
                    }
                }
            }
        });
    }
}
