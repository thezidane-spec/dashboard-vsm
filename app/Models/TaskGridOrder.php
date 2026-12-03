<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TaskGridOrder extends Model
{
    protected $fillable = ['division', 'task_keys'];

    protected $casts = [
        'task_keys' => 'array',
    ];

    private const CACHE_KEY = 'global_task_grid_orders';

    public static function forDivision(string $division): array
    {
        return (array) (static::allOrders()[$division] ?? []);
    }

    public static function allOrders(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addDay(), function () {
            return static::query()
                ->get(['division', 'task_keys'])
                ->mapWithKeys(fn (self $order) => [$order->division => $order->task_keys ?? []])
                ->all();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
