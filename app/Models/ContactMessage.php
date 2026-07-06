<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A message submitted through the public contact form on the marketing site.
 * Stored so the team can follow up, and logged on submission.
 */
class ContactMessage extends Model
{
    protected $fillable = [
        'name',
        'email',
        'company',
        'phone',
        'service',
        'message',
    ];
}
