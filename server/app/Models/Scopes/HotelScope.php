<?php

namespace App\Models\Scopes;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class HotelScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        if (Tenant::check()) {
          $builder->where($model->qualifyColumn($model->getHotelColumn()), Tenant::id());
        }
    }
}
