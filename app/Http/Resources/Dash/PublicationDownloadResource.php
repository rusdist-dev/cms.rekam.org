<?php

namespace App\Http\Resources\Dash;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationDownloadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'description' => $this->description,
            // Null once the publication itself has been deleted (nullOnDelete).
            'publication' => $this->publication ? [
                'id' => $this->publication->id,
                'title' => $this->publication->title['id'] ?? null,
            ] : null,
            'ip' => $this->ip,
            'emailed_at' => $this->emailed_at?->format('Y-m-d H:i'),
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
        ];
    }
}
