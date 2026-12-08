<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Scan extends Model
{
    protected $fillable = [
        'user_id',
        'plastic_type_id',
        'image_path',
        'confidence',
        'bbox_json',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'bbox_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plasticType(): BelongsTo
    {
        return $this->belongsTo(PlasticType::class);
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
