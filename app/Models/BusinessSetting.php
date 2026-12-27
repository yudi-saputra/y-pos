<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'address', 'phone', 'email', 'tax_rate', 'logo_path'])]
class BusinessSetting extends Model
{
    /**
     * @var array<string, string>
     */
    protected $casts = [
        'tax_rate' => 'decimal:2',
    ];
}
