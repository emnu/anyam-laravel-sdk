<?php

namespace Anyam\Sdk\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Local read-only shadow mirror of Anyam Control Plane users.
 * Enables fast local SQL JOINs (e.g. products.created_by_user_id = anyam_users.id)
 * without coupling consumer apps to the Control Plane database.
 */
class AnyamUserRecord extends Model
{
    protected $table = 'anyam_users';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'email',
        'status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
        ];
    }
}
