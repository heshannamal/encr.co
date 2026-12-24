<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageItem extends Model
{
    protected $fillable = [
        'uuid',
        'owner_id',
        'parent_id',
        'name',
        'relative_path',
        'original_relative_path',
        'is_directory',
        'mime_type',
        'extension',
        'size',
        'checksum',
        'filesystem_inode',
        'is_starred',
        'trashed_at',
        'last_opened_at',
        'filesystem_modified_at',
    ];

    protected $casts = [
        'is_directory' => 'boolean',
        'size' => 'integer',
        'is_starred' => 'boolean',
        'trashed_at' => 'datetime',
        'last_opened_at' => 'datetime',
        'filesystem_modified_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function shares()
    {
        return $this->hasMany(UserStorageShare::class, 'item_id');
    }

    public function versions()
    {
        return $this->hasMany(UserStorageVersion::class, 'item_id')->orderBy('version_number', 'desc');
    }
}
