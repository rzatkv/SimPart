<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketDepartment;
use App\Models\TicketMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Support tickets (buyer panel). All endpoints require Sanctum auth and
 * are scoped to the authenticated user's own tickets.
 *
 * Status rules: create → open; user reply → open (reopens answered /
 * closed); close → closed. 'answered' exists in the enum for future
 * support use — nothing sets it in this round (no admin side).
 *
 * Attachments live on the PRIVATE local disk (storage/app/private/
 * tickets/) and are served only via the authenticated download endpoint.
 */
class TicketController extends Controller
{
    /** Max attachment size: 10 MB. */
    public const MAX_ATTACHMENT_KB = 10240;

    public const ALLOWED_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'txt', 'zip'];

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, ?array $fields = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($fields !== null) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationFail($validator): JsonResponse
    {
        $fields = $validator->errors()->toArray();
        $message = (string) collect($fields)->flatten()->first();

        return $this->fail('VALIDATION_ERROR', $message, 400, $fields);
    }

    private function perPage(Request $request): int
    {
        return max(1, min(50, (int) $request->query('per_page', 15)));
    }

    /** Find the ticket or answer 404 / 403 (exists but belongs to someone else). */
    private function ownedTicket(int|string $id, int $userId): Ticket|JsonResponse
    {
        $ticket = Ticket::query()->with('ticketDepartment')->find($id);
        if (! $ticket) {
            return $this->fail('NOT_FOUND', 'تیکتی با این شناسه یافت نشد.', 404);
        }
        if ((int) $ticket->user_id !== $userId) {
            return $this->fail('FORBIDDEN', 'به این تیکت دسترسی ندارید.', 403);
        }

        return $ticket;
    }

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
            'messages_count' => $ticket->messages_count ?? $ticket->messages()->count(),
            'created_at' => $ticket->created_at?->toISOString(),
            'updated_at' => $ticket->updated_at?->toISOString(),
        ];
    }

    private function messageArray(TicketMessage $message, int $authUserId, int $ticketId): array
    {
        return [
            'id' => $message->id,
            'user_id' => $message->user_id,
            'is_mine' => $message->user_id !== null && (int) $message->user_id === $authUserId,
            'author' => $message->user_id === null
                ? 'support'
                : ((int) $message->user_id === $authUserId ? 'me' : 'support'),
            'body' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
            'attachment' => $message->hasAttachment() ? [
                'name' => $message->attachment_name,
                'size' => (int) $message->attachment_size,
                'mime' => $message->attachment_mime,
                'download_url' => '/api/v1/tickets/'.$ticketId.'/attachments/'.$message->id.'/download',
            ] : null,
        ];
    }

    private function threadArray(Ticket $ticket, int $authUserId): array
    {
        $ticket->load(['ticketDepartment', 'messages']);

        return array_merge($this->ticketArray($ticket), [
            'messages' => $ticket->messages
                ->map(fn (TicketMessage $m) => $this->messageArray($m, $authUserId, $ticket->id))
                ->values()->all(),
        ]);
    }

    /**
     * Store one uploaded attachment on the private disk.
     * Returns [path, original name, size, mime].
     */
    private function storeAttachment($file): array
    {
        $path = Storage::disk('local')->putFile('tickets', $file);

        return [
            'attachment_path' => $path,
            'attachment_name' => $file->getClientOriginalName(),
            'attachment_size' => $file->getSize(),
            'attachment_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
        ];
    }

    private function attachmentRules(): array
    {
        return ['nullable', 'file', 'max:'.self::MAX_ATTACHMENT_KB, 'mimes:'.implode(',', self::ALLOWED_MIMES)];
    }

    private function attachmentMessages(): array
    {
        return [
            'attachment.file' => 'فایل پیوست معتبر نیست.',
            'attachment.max' => 'حجم فایل حداکثر ۱۰ مگابایت باشد.',
            'attachment.mimes' => 'نوع فایل مجاز نیست؛ فقط jpg، png، webp، pdf، doc، docx، txt و zip.',
        ];
    }

    // ------------------------------------------------------------------
    // POST /tickets — create (status → open)
    // ------------------------------------------------------------------

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'integer', Rule::exists('ticket_departments', 'id')->where('is_active', true)],
            'section' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:10000'],
            'attachment' => $this->attachmentRules(),
        ], array_merge([
            'title.required' => 'عنوان تیکت را وارد کنید.',
            'title.max' => 'عنوان تیکت حداکثر ۲۵۵ کاراکتر باشد.',
            'department_id.required' => 'بخش را انتخاب کنید.',
            'department_id.exists' => 'بخش انتخاب‌شده معتبر نیست.',
            'section.required' => 'موضوع تیکت را وارد کنید.',
            'section.max' => 'موضوع حداکثر ۱۰۰ کاراکتر باشد.',
            'body.required' => 'متن پیام را وارد کنید.',
            'body.max' => 'متن پیام حداکثر ۱۰۰۰۰ کاراکتر باشد.',
        ], $this->attachmentMessages()));

        if ($validator->fails()) {
            return $this->validationFail($validator);
        }

        $user = $request->user();
        $department = TicketDepartment::find($request->input('department_id'));
        $body = trim((string) $request->input('body'));

        $ticket = DB::transaction(function () use ($request, $user, $department, $body) {
            $attrs = [
                'user_id' => $user->id,
                'department_id' => $department->id,
                'title' => trim((string) $request->input('title')),
                'section' => trim((string) $request->input('section')),
                'status' => Ticket::STATUS_OPEN,
            ];

            // Legacy dual-write when the flat 110011 tickets table is in
            // use (its department/text columns are NOT NULL).
            if (Schema::hasColumn('tickets', 'department')) {
                $attrs['department'] = $department->name;
            }
            if (Schema::hasColumn('tickets', 'text')) {
                $attrs['text'] = $body;
            }

            $ticket = Ticket::create($attrs);

            $messageAttrs = [
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'body' => $body,
            ];
            if ($request->hasFile('attachment')) {
                $messageAttrs = array_merge($messageAttrs, $this->storeAttachment($request->file('attachment')));
                if (Schema::hasColumn('tickets', 'file_path')) {
                    $ticket->update([
                        'file_path' => $messageAttrs['attachment_path'],
                        'file_name' => $messageAttrs['attachment_name'],
                    ]);
                }
            }
            TicketMessage::create($messageAttrs);

            return $ticket;
        });

        return $this->ok($this->threadArray($ticket->fresh(), $user->id), 201);
    }

    // ------------------------------------------------------------------
    // GET /tickets — mine, paginated, optional ?status= filter
    // ------------------------------------------------------------------

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        if (is_string($status) && $status !== '' && ! in_array($status, Ticket::STATUSES, true)) {
            return $this->fail('VALIDATION_ERROR', 'وضعیت معتبر نیست.', 400, [
                'status' => ['وضعیت معتبر نیست.'],
            ]);
        }

        $query = Ticket::query()
            ->with('ticketDepartment')
            ->withCount('messages')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $tickets = $query->paginate($this->perPage($request));
        $items = $tickets->through(fn (Ticket $t) => $this->ticketArray($t))->items();

        return $this->ok(ContentController::paginatorArray($tickets, $items));
    }

    // ------------------------------------------------------------------
    // GET /tickets/{id} — thread with messages + attachment info
    // ------------------------------------------------------------------

    public function show(Request $request, int|string $id): JsonResponse
    {
        $ticket = $this->ownedTicket($id, $request->user()->id);
        if ($ticket instanceof JsonResponse) {
            return $ticket;
        }

        return $this->ok($this->threadArray($ticket, $request->user()->id));
    }

    // ------------------------------------------------------------------
    // POST /tickets/{id}/replies — user reply reopens the ticket
    // ------------------------------------------------------------------

    public function reply(Request $request, int|string $id): JsonResponse
    {
        $ticket = $this->ownedTicket($id, $request->user()->id);
        if ($ticket instanceof JsonResponse) {
            return $ticket;
        }

        $validator = Validator::make($request->all(), [
            'body' => ['required', 'string', 'max:10000'],
            'attachment' => $this->attachmentRules(),
        ], array_merge([
            'body.required' => 'متن پیام را وارد کنید.',
            'body.max' => 'متن پیام حداکثر ۱۰۰۰۰ کاراکتر باشد.',
        ], $this->attachmentMessages()));

        if ($validator->fails()) {
            return $this->validationFail($validator);
        }

        $messageAttrs = [
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => trim((string) $request->input('body')),
        ];
        if ($request->hasFile('attachment')) {
            $messageAttrs = array_merge($messageAttrs, $this->storeAttachment($request->file('attachment')));
        }

        $message = DB::transaction(function () use ($ticket, $messageAttrs) {
            $created = TicketMessage::create($messageAttrs);
            // A user reply reopens the ticket (answered/closed → open).
            if ($ticket->status !== Ticket::STATUS_OPEN) {
                $ticket->update(['status' => Ticket::STATUS_OPEN]);
            }

            return $created;
        });

        return $this->ok([
            'message' => $this->messageArray($message, $request->user()->id, $ticket->id),
            'ticket_status' => $ticket->fresh()->status,
        ], 201);
    }

    // ------------------------------------------------------------------
    // POST /tickets/{id}/close
    // ------------------------------------------------------------------

    public function close(Request $request, int|string $id): JsonResponse
    {
        $ticket = $this->ownedTicket($id, $request->user()->id);
        if ($ticket instanceof JsonResponse) {
            return $ticket;
        }

        $ticket->update(['status' => Ticket::STATUS_CLOSED]);

        return $this->ok($this->ticketArray($ticket->fresh()));
    }

    // ------------------------------------------------------------------
    // GET /tickets/{id}/attachments/{message}/download
    // ------------------------------------------------------------------

    public function download(Request $request, int|string $id, int|string $messageId): StreamedResponse|JsonResponse
    {
        $ticket = $this->ownedTicket($id, $request->user()->id);
        if ($ticket instanceof JsonResponse) {
            return $ticket;
        }

        $message = TicketMessage::query()
            ->where('ticket_id', $ticket->id)
            ->where('id', $messageId)
            ->first();

        if (! $message || ! $message->hasAttachment()) {
            return $this->fail('NOT_FOUND', 'پیوستی یافت نشد.', 404);
        }

        if (! Storage::disk('local')->exists($message->attachment_path)) {
            return $this->fail('NOT_FOUND', 'فایل پیوست یافت نشد.', 404);
        }

        return Storage::disk('local')->download(
            $message->attachment_path,
            $message->attachment_name,
            ['Content-Type' => $message->attachment_mime ?: 'application/octet-stream'],
        );
    }
}
