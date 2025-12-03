<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $table = 'warehouses';
    protected $primaryKey = 'WarehouseID';
    public $timestamps = false;

    protected $fillable = ['WarehouseName','IsDefault'];

    protected $casts = [
        'IsDefault' => 'boolean',
    ];

    /**
     * Get the id attribute (maps to WarehouseID)
     */
    public function getIdAttribute()
    {
        return $this->attributes['WarehouseID'] ?? null;
    }

    /**
     * Get the name attribute (maps to WarehouseName)
     */
    public function getNameAttribute()
    {
        return $this->attributes['WarehouseName'] ?? null;
    }
}