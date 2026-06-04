<?php

namespace App\Http\Requests\Announcement;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'is_active' => 'sometimes|boolean',
            'published_at' => 'sometimes|date',
            'send_notification' => 'sometimes|boolean',
        ];
    }
}
