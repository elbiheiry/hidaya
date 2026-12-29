<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Plan extends Model
{
    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null): Builder
    {
        return $this->query()
            ->whereAny(['en_title', 'ar_title', 'en_description', 'ar_description'], 'LIKE', "%{$search}%")
            ->orderBy($orderby ?? 'created_at', $order ?? 'desc');
    }

    public function purchase(): HasOne
    {
        return $this->hasOne(PlanPurchase::class, 'plan_id')
            ->where('user_id', Auth::id())
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }
}
