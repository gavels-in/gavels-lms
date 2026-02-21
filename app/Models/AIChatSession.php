<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIChatSession extends Model
{
    use SoftDeletes;

    protected $table = 'ai_chat_sessions';

    protected $fillable = [
        'student_id',
        'admin_id',
        'institute_id',
        'title',
        'status',
        'total_messages',
    ];

    /**
     * Get the student (user) associated with the session.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class , 'student_id');
    }

    /**
     * Get the admin (user) associated with the session.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class , 'admin_id');
    }

    /**
     * Get the institute associated with the session.
     */
    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class , 'institute_id');
    }

    /**
     * Get the messages for the chat session.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AIChatMessage::class , 'session_id');
    }
}
