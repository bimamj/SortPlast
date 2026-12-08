<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlasticType extends Model
{
    protected $fillable = [
        'code',
        'resin_number',
        'full_name',
        'recyclability_tier',
        'recyclability_label',
        'description',
        'common_items_json',
        'safety_note',
        'disposal_guide_json',
        'is_recyclable',
    ];

    protected function casts(): array
    {
        return [
            'resin_number' => 'integer',
            'common_items_json' => 'array',
            'disposal_guide_json' => 'array',
            'is_recyclable' => 'boolean',
        ];
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }

    public function toFrontendArray(): array
    {
        return [
            'code' => $this->code,
            'resin_number' => $this->resin_number,
            'full_name' => $this->full_name,
            'recyclability_tier' => $this->recyclability_tier,
            'recyclability_label' => $this->recyclability_label,
            'description' => $this->description,
            'common_items' => $this->common_items_json ?? [],
            'safety_note' => $this->safety_note,
            'disposal_guide' => $this->disposal_guide_json ?? [],
            'is_recyclable' => (bool) $this->is_recyclable,
        ];
    }
}
