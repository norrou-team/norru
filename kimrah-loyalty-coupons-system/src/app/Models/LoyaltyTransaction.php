<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    protected $table = 'tbl_loyalty_transactions';

    protected $fillable = [
        'customer_id',
        'boutique_id',
        'order_id',
        'transaction_type',
        'points',
        'points_balance_after',
        'description',
        'reference_code',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo('App\Models\Customer', 'customer_id');
    }

    public function boutique()
    {
        return $this->belongsTo('App\Models\Boutique', 'boutique_id');
    }

    public function order()
    {
        return $this->belongsTo('App\Models\Order', 'order_id');
    }
}