<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subscription extends Model
{
    protected $fillable = ['title', 'description'];

    /** Uses withCount('contacts') when it was loaded, otherwise runs one count query. */
    public function getContactCountAttribute(): int
    {
        return (int) ($this->attributes['contacts_count'] ?? $this->contacts()->count());
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'subscription_contacts')->withTimestamps();
    }
}
