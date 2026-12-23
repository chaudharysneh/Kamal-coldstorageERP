<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasFactory;

    protected $fillable = ['module'];

    public const HIDDEN_MODULES = [
        'Invoices',
        'Advance Pay',
        'Attendance',
        'Transaction',
        'Leaves',
        'Payroll',
        'Follow Ups',
        'Meetings',
        'Manage Leads',
        'Tickets',
        'TDS Report',
        'Financers',
        'Online Store',
    ];

    /**
     * Exclude hidden modules from staff permission lists.
     */
    public function scopeVisible($query)
    {
        return $query->whereNotIn('module', self::HIDDEN_MODULES);
    }
}
