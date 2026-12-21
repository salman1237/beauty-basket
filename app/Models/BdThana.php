<?php

namespace FleetCart\Models;

use Illuminate\Database\Eloquent\Model;

class BdThana extends Model
{
    protected $table = 'bd_thanas';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function district()
    {
        return $this->belongsTo(BdDistrict::class, 'district_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
