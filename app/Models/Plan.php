<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;

class Plan extends Model
{
    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'plans.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('plans.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('plans.ar_title', 'LIKE', '%' . $search . '%')
                ->orWhere('plans.en_description', 'LIKE', '%' . $search . '%')
                ->orWhere('plans.ar_description', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    
    public function purchase(){
        return $this->hasOne('\App\Models\PlanPurchase','plan_id')->where('user_id',Auth::user()->id)->where('start_date','<=',date('Y-m-d'))->where('end_date','>=',date('Y-m-d'));
    }

}
