<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class AppBanner extends Model
{
    use HasFactory;

    protected $table = 'app_banners';

    protected $fillable = [
        'titulo',
        'imagen_url',
        'orden',
        'is_active',
        'camara_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'orden' => 'integer',
    ];

    protected static function booted(): void
    {
    static::creating(function (self $banner) {
            static::assertOrdenRange($banner);

            if ($banner->camara_id === null) {
                return;
            }

            $existingCount = static::where('camara_id', $banner->camara_id)
                ->where('is_active', true)
                ->count();
            if ($existingCount >= 3) {
                throw ValidationException::withMessages([
                    'camara_id' => 'Cada cámara puede tener un máximo de 3 banners.',
                ]);
            }
        });

    static::updating(function (self $banner) {
            static::assertOrdenRange($banner);

            if (! $banner->isDirty('camara_id')) {
                return;
            }

            if ($banner->camara_id === null) {
                return;
            }

            $existingCount = static::where('camara_id', $banner->camara_id)
                ->where('is_active', true)
                ->whereKeyNot($banner->getKey())
                ->count();

            if ($existingCount >= 3) {
                throw ValidationException::withMessages([
                    'camara_id' => 'Cada cámara puede tener un máximo de 3 banners.',
                ]);
            }
        });
    }

    protected static function assertOrdenRange(self $banner): void
    {
        if ($banner->orden < 1 || $banner->orden > 3) {
            throw ValidationException::withMessages([
                'orden' => 'El orden del banner debe estar entre 1 y 3.',
            ]);
        }
    }

    public function camara(): BelongsTo
    {
        return $this->belongsTo(Camara::class);
    }
}
