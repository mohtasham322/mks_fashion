<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Sequential human-facing numbers. Sequence::next('order') → 1049, 1050, …
 * Safe under concurrency (row lock inside a transaction).
 */
class Sequence extends Model
{
    protected $primaryKey = 'name';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['name', 'next_value'];

    public static function next(string $name, int $startAt = 1): int
    {
        return DB::transaction(function () use ($name, $startAt) {
            $row = static::query()->lockForUpdate()->find($name);

            if (! $row) {
                static::query()->create(['name' => $name, 'next_value' => $startAt + 1]);

                return $startAt;
            }

            $value = (int) $row->next_value;
            $row->update(['next_value' => $value + 1]);

            return $value;
        });
    }
}
