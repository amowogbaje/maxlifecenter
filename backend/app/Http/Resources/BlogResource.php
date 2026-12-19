<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'admin_id'   => $this->admin_id,
            'title'      => $this->title,
            'slug'       => $this->slug,
            'excerpt'    => $this->excerpt,
            'body_html'  => $this->body_html,
            // asset(null) would return the site root, which is not an image.
            'image'      => $this->image ? asset($this->image) : null,
            'status'     => $this->status,
            'featured'   => (bool) $this->featured,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'admin'      => new AdminResource($this->whenLoaded('admin')),
        ];
    }
}
