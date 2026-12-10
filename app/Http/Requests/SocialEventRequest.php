<?php

namespace App\Http\Requests;

use App\Models\SocialEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SocialEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(SocialEvent::TYPES)],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'timezone' => ['required', 'timezone:all'],
            'meeting_point' => ['required', 'string', 'max:200'],
            'meeting_lat' => ['required', 'numeric', 'between:-90,90'],
            'meeting_lng' => ['required', 'numeric', 'between:-180,180'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'pace' => ['nullable', 'string', 'max:60'],
            'visibility' => ['required', Rule::in(SocialEvent::VISIBILITIES)],
            'max_attendees' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'gpx' => ['nullable', 'file', 'max:5120', 'extensions:gpx'],
            'remove_gpx' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'meeting_lat.required' => 'Tap the map to set the meeting point.',
            'meeting_lng.required' => 'Tap the map to set the meeting point.',
            'gpx.extensions' => 'The route must be a .gpx file.',
        ];
    }
}
