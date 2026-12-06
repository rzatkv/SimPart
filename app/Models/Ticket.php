<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Support ticket (spec shape, ticket round 2026-12-05): department via
 * ticket_departments FK, thread in ticket_messages.
 *
 * NOTE: another agent previously created a flat Ticket model (string
 * department, text, file_path on the ticket itself) with migration
 * 110011. This version replaces it per the ticket-scope brief; the
 * flat columns still exist in the DB when that migration runs first,
 * but this model only uses the spec columns.
 */
class Ticket extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_ANSWERED = 'answered';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_ANSWERED, self::STATUS_CLOSED];

    // 'department', 'text', 'file_path', 'file_name' are legacy columns
    // from the flat 110011 tickets table — dual-written when present so
    // the other agent's panel code keeps working (see 120008 migration).
    protected $fillable = [
        'user_id', 'department_id', 'title', 'section', 'status',
        'department', 'text', 'file_path', 'file_name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Named ticketDepartment (not department): the flat 110011 tickets
     * table has a `department` VARCHAR column, and an attribute of the
     * same name would shadow a department() relation.
     */
    public function ticketDepartment(): BelongsTo
    {
        return $this->belongsTo(TicketDepartment::class, 'department_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at')->orderBy('id');
    }
}
