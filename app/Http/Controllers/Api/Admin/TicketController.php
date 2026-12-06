<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\TicketReplyRequest;
use App\Models\Ticket;
use App\Models\TicketDepartment;
use App\Models\TicketMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Admin tickets: list / show / reply / close / reopen.
 *
 * An admin reply is a TicketMessage with user_id NULL — the same "support"
 * author the user-side thread renderer already understands
 * (TicketController::messageArray: null user → author 'support').
 * Replying sets the ticket status to 'answered'. Attachments go to the
 * same private disk (storage/app/private/tickets/) as user attachments.
 */
class TicketController extends AdminBaseController
{
    public const MAX_ATTACHMENT_KB = 10240;

    // ------------------------------------------------------------------
    // GET /tickets (+?status&department)
    // ------------------------------------------------------------------

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        if (is_string($status) && $status !== '' && ! in_array($status, Ticket::STATUSES, true)) {
            return $this->fail('VALIDATION_ERROR', 'وضعیت تیکت معتبر نیست.', 400, [
                'status' => ['وضعیت تیکت معتبر نیست.'],
            ]);
        }

        $query = Ticket::query()
            ->with(['ticketDepartment', 'user'])
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $department = $request->query('department');
        if (is_string($department) && $department !== '') {
            if (ctype_digit($department)) {
                $query->where('department_id', (int) $department);
            } else {
                $departmentId = TicketDepartment::where('slug', $department)->value('id');
                $query->where('department_id', $departmentId ?? -1);
            }
        }

        $tickets = $query->paginate($this->perPage($request));
        $items = $tickets->getCollection()->map(fn (Ticket $t) => $this->ticketArray($t))->all();

        return $this->ok($this->paginatorArray($tickets, $items));
    }

    // ------------------------------------------------------------------
    // GET /tickets/{ticket} — thread with messages
    // ------------------------------------------------------------------

    public function show(Ticket $ticket): JsonResponse
    {
        $ticket->loadMissing(['ticketDepartment', 'user', 'messages']);

        return $this->ok(array_merge($this->ticketArray($ticket), [
            'messages' => $ticket->messages->map(fn (TicketMessage $m) => $this->messageArray($m, $ticket->id))->all(),
        ]));
    }

    // ------------------------------------------------------------------
    // POST /tickets/{ticket}/reply — admin,manager,support only (route).
    // ------------------------------------------------------------------

    public function reply(TicketReplyRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        $messageAttrs = [
            'ticket_id' => $ticket->id,
            'user_id' => null, // admin/support author
            'body' => trim((string) $data['text']),
        ];

        $file = $request->file('file') ?? $request->file('attachment');
        if ($file) {
            $path = Storage::disk('local')->putFile('tickets', $file);
            $messageAttrs = array_merge($messageAttrs, [
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'attachment_size' => $file->getSize(),
                'attachment_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
            ]);
        }

        $message = DB::transaction(function () use ($ticket, $messageAttrs) {
            $created = TicketMessage::create($messageAttrs);
            $ticket->update(['status' => Ticket::STATUS_ANSWERED]);

            return $created;
        });

        return $this->ok([
            'message' => $this->messageArray($message, $ticket->id),
            'ticket_status' => $ticket->fresh()->status,
        ], 201);
    }

    // ------------------------------------------------------------------
    // PATCH /tickets/{ticket}/close — admin,manager,support only (route).
    // ------------------------------------------------------------------

    public function close(Ticket $ticket): JsonResponse
    {
        $ticket->update(['status' => Ticket::STATUS_CLOSED]);

        return $this->ok($this->ticketArray($ticket->fresh()));
    }

    // ------------------------------------------------------------------
    // PATCH /tickets/{ticket}/reopen — admin,manager,support only (route).
    // ------------------------------------------------------------------

    public function reopen(Ticket $ticket): JsonResponse
    {
        $ticket->update(['status' => Ticket::STATUS_OPEN]);

        return $this->ok($this->ticketArray($ticket->fresh()));
    }

    // ------------------------------------------------------------------
    // Shapes
    // ------------------------------------------------------------------

    private function ticketArray(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'title' => $ticket->title,
            'section' => $ticket->section,
            'status' => $ticket->status,
            'department' => $ticket->ticketDepartment ? [
                'id' => $ticket->ticketDepartment->id,
                'name' => $ticket->ticketDepartment->name,
                'slug' => $ticket->ticketDepartment->slug,
            ] : null,
            'user' => $ticket->user ? [
                'id' => $ticket->user->id,
                'name' => $ticket->user->name,
                'mobile' => $ticket->user->mobile,
            ] : null,
            'messages_count' => $ticket->messages_count ?? $ticket->messages()->count(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
        ];
    }

    private function messageArray(TicketMessage $message, int $ticketId): array
    {
        return [
            'id' => $message->id,
            'user_id' => $message->user_id,
            'author' => $message->user_id === null ? 'support' : 'user',
            'body' => $message->body,
            'created_at' => $message->created_at?->toIso8601String(),
            'attachment' => $message->hasAttachment() ? [
                'name' => $message->attachment_name,
                'size' => (int) $message->attachment_size,
                'mime' => $message->attachment_mime,
                'download_url' => '/api/v1/tickets/'.$ticketId.'/attachments/'.$message->id.'/download',
            ] : null,
        ];
    }
}
