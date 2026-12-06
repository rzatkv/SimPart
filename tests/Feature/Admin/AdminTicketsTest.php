<?php

namespace Tests\Feature\Admin;

use App\Models\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Admin tickets: list / show / reply / close / reopen.
 */
class AdminTicketsTest extends AdminTestCase
{
    public function test_list_filters_by_status_and_department_slug(): void
    {
        $this->loginAs('admin');
        $this->makeTicket();
        $this->makeTicket(['status' => 'closed']);

        $open = $this->getJson('/api/v1/admin/tickets?status=open');
        $open->assertOk();
        $this->assertSame(1, $open->json('data.meta.total'));

        $byDept = $this->getJson('/api/v1/admin/tickets?department=technical');
        $byDept->assertOk();
        $this->assertSame(2, $byDept->json('data.meta.total'));
        $this->assertSame('پشتیبانی فنی', $byDept->json('data.data.0.department.name'));
    }

    public function test_show_includes_user_and_messages(): void
    {
        $this->loginAs('support');
        $ticket = $this->makeTicket();

        $response = $this->getJson('/api/v1/admin/tickets/'.$ticket->id);

        $response->assertOk();
        $data = $response->json('data');
        $this->assertSame('open', $data['status']);
        $this->assertNotNull($data['user']);
        $this->assertCount(1, $data['messages']);
        $this->assertSame('user', $data['messages'][0]['author']);
    }

    public function test_reply_creates_support_message_and_marks_answered(): void
    {
        $this->loginAs('support');
        $ticket = $this->makeTicket();

        $response = $this->postJson('/api/v1/admin/tickets/'.$ticket->id.'/reply', [
            'text' => 'مشکل شما بررسی شد؛ سیم‌کارت فعال شد.',
        ]);

        $response->assertCreated();
        $this->assertSame('answered', $response->json('data.ticket_status'));
        $this->assertSame('support', $response->json('data.message.author'));
        $this->assertNull($response->json('data.message.user_id'));
        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'body' => 'مشکل شما بررسی شد؛ سیم‌کارت فعال شد.',
        ]);
    }

    public function test_reply_accepts_body_alias_and_file_attachment(): void
    {
        Storage::fake('local');
        $this->loginAs('manager');
        $ticket = $this->makeTicket();

        // postJson cannot carry a file — use a multipart post (the
        // controller still answers JSON; the spec envelope is explicit).
        $response = $this->withHeaders(['Accept' => 'application/json'])->post('/api/v1/admin/tickets/'.$ticket->id.'/reply', [
            'body' => 'فایل راهنما پیوست شد.',
            'file' => UploadedFile::fake()->create('guide.pdf', 100, 'application/pdf'),
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('data.message.attachment'));
        $this->assertSame('guide.pdf', $response->json('data.message.attachment.name'));
    }

    public function test_reply_requires_text(): void
    {
        $this->loginAs('admin');
        $ticket = $this->makeTicket();

        $this->postJson('/api/v1/admin/tickets/'.$ticket->id.'/reply', ['text' => ''])
            ->assertStatus(400);
    }

    public function test_close_and_reopen(): void
    {
        $this->loginAs('support');
        $ticket = $this->makeTicket();

        $this->patchJson('/api/v1/admin/tickets/'.$ticket->id.'/close')
            ->assertOk()->assertJsonPath('data.status', 'closed');
        $this->assertSame(Ticket::STATUS_CLOSED, $ticket->fresh()->status);

        $this->patchJson('/api/v1/admin/tickets/'.$ticket->id.'/reopen')
            ->assertOk()->assertJsonPath('data.status', 'open');
    }
}
