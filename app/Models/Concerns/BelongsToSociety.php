<?php

namespace App\Models\Concerns;

use App\Models\Society;
use App\Services\SocietyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes a model to the current society workspace and stamps new records with it.
 *
 * Fails closed: an authenticated user with no workspace (for example a Super Admin
 * who has not opened one) sees no society-owned rows at all.
 */
trait BelongsToSociety
{
    public static function bootBelongsToSociety(): void
    {
        static::addGlobalScope('society', function (Builder $builder) {
            $context = app(SocietyContext::class);

            if (! $context->enforced()) {
                return;
            }

            $id = $context->id();

            if ($id === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->getTable().'.society_id', $id);
        });

        static::creating(function ($model) {
            $context = app(SocietyContext::class);

            if ($context->enforced()) {
                // Never let a request write into another society's workspace.
                $model->society_id = $context->id();
            }
        });
    }

    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }
}
