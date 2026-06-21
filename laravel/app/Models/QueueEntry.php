<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QueueEntry extends Model
{
    use HasFactory;

    public const STATUS_WAITING = 'waiting';
    public const STATUS_CALLED = 'called';
    public const STATUS_DONE = 'done';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_LEFT = 'left';

    protected $fillable = [
        'queue_session_id',
        'user_id',
        'position',
        'status',
        'called_at',
    ];

    protected function casts(): array
    {
        return [
            'called_at' => 'datetime',
        ];
    }

    public function session()
    {
        return $this->belongsTo(QueueSession::class, 'queue_session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
