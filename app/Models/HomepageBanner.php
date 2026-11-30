<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageBanner extends Model
{
    protected $fillable = ['title', 'subtitle', 'image', 'link_url', 'position', 'is_active'];
    protected function casts(): array { return ['position' => 'integer', 'is_active' => 'boolean']; }
}
