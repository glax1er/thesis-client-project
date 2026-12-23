<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\MessageTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    use Audited;

    /** @use HasFactory<MessageTemplateFactory> */
    use HasFactory;

    protected $fillable = ['event', 'channel', 'title', 'body', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
