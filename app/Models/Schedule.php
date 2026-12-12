<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $fillable = [
        'film_id',
        'studio_id',
        'show_time',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'show_time' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Menghitung waktu selesai tayang berdasarkan durasi film (Revisi 5)
     */
    public function getEndTimeAttribute(): Carbon
    {
        $duration = (int) ($this->film?->duration ?? 120);

        return $this->show_time->copy()->addMinutes($duration);
    }

    /**
     * Format rentang jam tayang, contoh: "13:00 - 15:10 WIB"
     */
    public function getTimeRangeAttribute(): string
    {
        return $this->show_time->format('H:i') . ' - ' . $this->end_time->format('H:i') . ' WIB';
    }
}