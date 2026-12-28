<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class AnnouncementRequest extends AdminRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'audience' => ['required', Rule::in(['customers', 'admins'])],
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'action_url' => ['nullable', 'string', 'max:190', 'regex:~^/(?!/)~'],
        ];
    }
}
