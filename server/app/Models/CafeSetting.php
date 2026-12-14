<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeSetting extends Model
{
    protected $fillable = [
        'cafe_name',
        'cafe_subtitle',
        'primary_color',
        'accent_color',
        'currency',
    ];

    public static function current(): self
    {
        return self::first() ?? self::create([
            'cafe_name' => 'Rak Cafe',
            'cafe_subtitle' => 'Cafe & Breakfast House',
            'primary_color' => '#b45309',
            'accent_color' => '#78350f',
            'currency' => 'ETB',
        ]);
    }
}
