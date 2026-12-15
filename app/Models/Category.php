<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use HasImageUrl;

    protected $fillable = ['name', 'slug', 'image'];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
