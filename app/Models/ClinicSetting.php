<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicSetting extends Model
{
    protected $fillable = ['key', 'value'];
    public static function valueFor(string $key, mixed $default = null): mixed { return static::query()->where('key', $key)->value('value') ?? $default; }
}
