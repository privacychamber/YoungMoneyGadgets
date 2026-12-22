<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];
    protected $casts = ['value_json' => 'array'];

    public static function getConfig(string $key = 'store_config', array $default = []): array
    {
        $row = static::where('key', $key)->first();
        return array_merge($default, is_array($row?->value_json) ? $row->value_json : []);
    }
}
