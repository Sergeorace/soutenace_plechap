<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle de base Pléchap : UUID, garde des tables métier et horodatage
 * français (cree_le / maj_le / supprime_le) au lieu des timestamps Laravel.
 */
abstract class BaseModel extends Model
{
    use HasUuids;

    protected $guarded = [];

    public $timestamps = false;

    /** @var array<string, list<string>> */
    private static array $columnsCache = [];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if ($model->hasColumn('cree_le')) {
                $model->setAttribute('cree_le', $model->getAttribute('cree_le') ?? now());
            }
        });

        static::saving(function (self $model): void {
            if (! $model->wasRecentlyCreated && $model->hasColumn('maj_le')) {
                $model->setAttribute('maj_le', now());
            }
        });
    }

    public function hasColumn(string $column): bool
    {
        $table = $this->getTable();
        self::$columnsCache[$table] ??= $this->getConnection()
            ->getSchemaBuilder()
            ->getColumnListing($table);

        return in_array($column, self::$columnsCache[$table], true);
    }

    /** Exclut les lignes supprimées logiquement (colonne supprime_le). */
    public function scopeNotDeleted($query)
    {
        $model = $query->getModel();
        if ($model->hasColumn('supprime_le')) {
            $query->whereNull($model->qualifyColumn('supprime_le'));
        }

        return $query;
    }

    public function softDelete(): bool
    {
        if (! $this->hasColumn('supprime_le')) {
            return $this->delete();
        }

        return $this->forceFill(['supprime_le' => now()])->save();
    }
}
