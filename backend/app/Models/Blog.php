<?php

namespace App\Models;

use App\Helpers\EditorJsParser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Blog extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'body'     => 'array',
        'featured' => 'boolean',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function getExcerptAttribute(): string
    {
        $body = $this->body;

        if (! is_array($body) || empty($body['blocks'])) {
            return '';
        }

        $text = collect($body['blocks'])
            ->map(function ($block) {
                $data = $block['data'] ?? [];

                return match ($block['type'] ?? null) {
                    'paragraph', 'header', 'quote' => $data['text'] ?? '',
                    'list'      => implode(' ', EditorJsParser::flattenListItems($data['items'] ?? [])),
                    'checklist' => collect($data['items'] ?? [])->pluck('text')->implode(' '),
                    default     => '',
                };
            })
            ->filter()
            ->implode(' ');

        return Str::limit(trim(html_entity_decode(strip_tags($text))), 100);
    }

    public function getBodyHtmlAttribute(): string
    {
        return EditorJsParser::parse(is_array($this->body) ? $this->body : []);
    }
}
