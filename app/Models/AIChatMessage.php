<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIChatMessage extends Model
{
    use SoftDeletes;

    protected $table = 'ai_chat_messages';

    protected $fillable = [
        'session_id',
        'sender_type',
        'sender_id',
        'message',
        'tokens_used',
    ];

    /**
     * Get the session that owns the message.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AIChatSession::class , 'session_id');
    }
}
