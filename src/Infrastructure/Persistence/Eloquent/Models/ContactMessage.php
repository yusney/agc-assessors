<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

final class ContactMessage extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'email_sent', 'read_at'];

    /** @var array<string, string> */
    protected $casts = ['email_sent' => 'boolean', 'read_at' => 'datetime'];
}
