<?php

namespace FleetCart\Models;

use Illuminate\Database\Eloquent\Model;

class BdDistrict extends Model
{
    protected $table = 'bd_districts';

    protected $guarded = [];

    protected $casts = [
        'is_dhaka' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function thanas()
    {
        return $this->hasMany(BdThana::class, 'district_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
