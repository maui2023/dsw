<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceTicket extends Model
{
    protected $fillable = [
        'rkat_id',
        'block_id',
        'unit_id',
        'user_id',
        'title',
        'category',
        'location_detail',
        'severity',
        'description',
        'status',
        'photo_path',
    ];

    public const STATUS_LABELS = [
        'submitted' => 'Dihantar',
        'reviewed' => 'Disemak',
        'in_progress' => 'Dalam Tindakan',
        'pending_parts' => 'Menunggu Alat Ganti',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TicketUpdate::class)->oldest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }
}
