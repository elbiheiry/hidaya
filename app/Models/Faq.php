<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;

class Faq extends Model {

    protected $primaryKey = 'id';
    protected $table = "faqs";

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null) {
        $q = Faq::select('faqs.*');
        $orderby = $orderby ? $orderby : 'faqs.created_at';
        $order = $order ? $order : 'desc';
        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->whereRaw('LOWER(faqs.en_title) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
            });
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
