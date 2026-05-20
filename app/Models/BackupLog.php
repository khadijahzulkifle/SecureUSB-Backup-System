<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupLog extends Model
{
    protected $fillable = [
        'user_id',
        'encryption_key_id',
        'file_name',
        'file_size',
        'mime_type',
        'destination',
        'original_file_path',
        'encryption_status',
        'status',
        'encrypted_file_path',
        'backup_time',
    ];

    protected $casts = [
        'backup_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function encryptionKey(): BelongsTo
    {
        return $this->belongsTo(EncryptionKey::class);
    }
}
