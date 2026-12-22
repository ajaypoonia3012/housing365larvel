<?php

namespace App\Core\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasAutoSlug
{
    public static function bootHasAutoSlug(): void
    {
        static::saving(function (Model $model): void {
            $slugCol = $model->slugColumn();
            $current = trim((string) ($model->{$slugCol} ?? ''));

            if ($current !== '') {
                $model->{$slugCol} = $current;

                return;
            }

            $sourceCol = $model->slugSourceColumn();
            $sourceVal = trim((string) ($model->{$sourceCol} ?? ''));
            $base = Str::slug($sourceVal);

            if ($base === '') {
                $base = Str::slug(class_basename($model)) . '-' . Str::lower(Str::random(6));
            }

            $model->{$slugCol} = static::generateUniqueSlugValue($model, $base, $slugCol);
        });
    }

    protected function slugColumn(): string
    {
        return 'slug';
    }

    protected function slugSourceColumn(): string
    {
        return 'title';
    }

    protected static function generateUniqueSlugValue(Model $model, string $base, string $slugColumn = 'slug'): string
    {
        $candidate = $base;
        $suffix = 2;

        while (static::slugExistsOnModel($model, $candidate, $slugColumn)) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    protected static function slugExistsOnModel(Model $model, string $candidate, string $slugColumn): bool
    {
        $query = static::query()->where($slugColumn, $candidate);
        if ($model->exists && $model->getKey() !== null) {
            $query->whereKeyNot($model->getKey());
        }

        return $query->exists();
    }
}
