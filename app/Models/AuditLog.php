<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false; // we store created_at only

    protected $fillable = [
        'action', 'model', 'model_id', 'user_id', 'meta', 'created_at'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'meta' => 'array',
    ];
}