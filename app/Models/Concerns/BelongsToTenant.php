<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::creating(function ($model) {
            $context = app(TenantContext::class);
            if ($context->userId() && empty($model->user_id)) {
                $model->user_id = $context->userId();
            }
            if (property_exists($model, 'autoAssignBoutique') && $model->autoAssignBoutique && empty($model->boutique_id)) {
                $model->boutique_id = $context->boutiqueId();
            }
        });

        static::addGlobalScope('tenant', function (Builder $builder) {
            $context = app(TenantContext::class);

            if (!$context->shouldScope()) {
                return;
            }

            // Commandes artisan / tâches planifiées : aucun utilisateur connecté, pas de filtrage
            // (sinon le scope filtrerait sur user_id IS NULL et masquerait toutes les données)
            if (app()->runningInConsole() && !$context->userId() && !$context->boutiqueId()) {
                return;
            }

            // Priorité à la boutique pour partager les données entre administrateur et employés d'une même boutique
            if (static::hasTenantColumn($builder, 'boutique_id') && $context->boutiqueId()) {
                $builder->where($builder->getModel()->getTable() . '.boutique_id', $context->boutiqueId());
            } elseif (static::hasTenantColumn($builder, 'user_id')) {
                $builder->where($builder->getModel()->getTable() . '.user_id', $context->userId());
            }
        });
    }

    protected static function hasTenantColumn(Builder $builder, string $column): bool
    {
        return in_array($column, $builder->getModel()->getFillable(), true)
            || array_key_exists($column, $builder->getModel()->getCasts());
    }
}


