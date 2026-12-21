<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    /** @var array<string,mixed> values read in this request, per client */
    private static array $cache = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        $scope = (tenant('id') ?? 'central').':'.$key;
        if (! array_key_exists($scope, self::$cache) || app()->runningUnitTests()) {
            self::$cache[$scope] = static::query()->where('key', $key)->value('value');
        }

        return self::$cache[$scope] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache[(tenant('id') ?? 'central').':'.$key] = $value;
    }

    /** A list stored as JSON (e.g. the company's phone numbers). @return list<string> */
    public static function list(string $key): array
    {
        $v = json_decode((string) static::get($key, '[]'), true);

        return is_array($v) ? array_values(array_filter($v, 'filled')) : [];
    }
}
