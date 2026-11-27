<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    public const PAGES = [
        'warranty' => 'Warranty page',
        'sell' => 'Sell / part exchange page',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
