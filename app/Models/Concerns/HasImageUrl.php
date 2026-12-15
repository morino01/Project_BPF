<?php

namespace App\Models\Concerns;

trait HasImageUrl
{
    /**
     * 'img/...'  -> file bawaan template di public/img
     * lainnya    -> file hasil upload di storage/app/public (butuh: php artisan storage:link)
     */
    public function getImageUrlAttribute(): string
    {
        if (! $this->image) {
            return asset('img/product/placeholder.png'); // placeholder
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        return str_starts_with($this->image, 'img/')
            ? asset($this->image)
            : asset('storage/'.$this->image);
    }
}
