<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageAdminLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'admin_user_id',
        'target_user_id',
        'action',
        'description',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
