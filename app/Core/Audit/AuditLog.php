<?php

namespace App\Core\Audit;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'module_slug', 'action', 'subject_type', 'subject_id',
        'properties', 'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
    ];
}
