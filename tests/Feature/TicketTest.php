<?php

namespace Tests\Feature;

use App\Models\TicketDepartment;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Support tickets: create / list (mine only) / thread / reply / close /
 * attachment upload + authenticated download.
 *
 * Run: DB_DATABASE=simpart_test_content php artisan test --filter=TicketTest
 */
class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $departmentId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);

        $this->user = User::factory()->create(['mobile' => '09123456789']);
        $this->departmentId = TicketDepartment::where('slug', 'technical')->value('id');
    }

    private function login(?User $user = null): void
    {
        Sanctum::actingAs($user ?? $this->user);
    }

    private function createTicket(array $overrides = [], ?User $as = null): array
    {
        $this->login($as);
        $response = $this->postJson('/api/v1/tickets', array_merge([
            'title' => 'سیم‌کارت من فعال نمی‌شود',
            'department_id' => $this->departmentId,
            'section' => 'فعال‌سازی',
            'body' => 'سلام، سیم‌کارت را دریافت کردم ولی فعال نمی‌شود.',
        ], $overrides));

        $response->assertCreated();

        return $response->json('data');
    }

    // ------------------------------------------------------------------
    // Auth + validation
    // ------------------------------------------------------------------

    public function test_unauthenticated_requests_are_rejected(): void
    {
        // No login() call here: auth:sanctum must reject with 401.
        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->postJson('/api/v1/tickets', [
            'title' => 'x', 'department_id' => 1, 'section' => 'y', 'body' => 'z',
        ])->assertUnauthorized();
    }

    public function test_create_validates_required_fields(): void
    {
        $this->login();
        $this->postJson('/api/v1/tickets', [])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['fields' => ['title', 'department_id', 'section', 'body']]]);

        $this->postJson('/api/v1/tickets', [
            'title' => 't', 'department_id' => 99999, 'section' => 's', 'body' => 'b',
        ])->assertStatus(400)
            ->assertJsonPath('error.fields.department_id.0', 'بخش انتخاب‌شده معتبر نیست.');

        $this->postJson('/api/v1/tickets', [
            'title' => 't', 'department_id' => $this->departmentId,
            'section' => str_repeat('ا', 101), 'body' => 'b',
        ])->assertStatus(400)
            ->assertJsonPath('error.fields.section.0', 'موضوع حداکثر ۱۰۰ کاراکتر باشد.');
    }

    // ------------------------------------------------------------------
    // Create + thread
    // ------------------------------------------------------------------

    public function test_create_ticket_starts_open_with_first_message(): void
    {
        $ticket = $this->createTicket();

        $this->assertSame('open', $ticket['status']);
        $this->assertSame('سیم‌کارت من فعال نمی‌شود', $ticket['title']);
        $this->assertSame('پشتیبانی فنی', $ticket['department']['name']);
        $this->assertSame(1, $ticket['messages_count']);
        $this->assertCount(1, $ticket['messages']);
        $this->assertSame('سلام، سیم‌کارت را دریافت کردم ولی فعال نمی‌شود.', $ticket['messages'][0]['body']);
        $this->assertTrue($ticket['messages'][0]['is_mine']);
        $this->assertNull($ticket['messages'][0]['attachment']);

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('ticket_messages', 1);
    }

    public function test_show_thread_lists_messages_in_order(): void
    {
        $ticket = $this->createTicket();
        $this->login();
        $this->postJson("/api/v1/tickets/{$ticket['id']}/replies", ['body' => 'پیگیری: هنوز فعال نشده.'])
            ->assertCreated();

        $this->getJson("/api/v1/tickets/{$ticket['id']}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket['id'])
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.body', 'سلام، سیم‌کارت را دریافت کردم ولی فعال نمی‌شود.')
            ->assertJsonPath('data.messages.1.body', 'پیگیری: هنوز فعال نشده.');
    }

    public function test_show_unknown_ticket_returns_404_and_others_ticket_returns_403(): void
    {
        $this->login();
        $this->getJson('/api/v1/tickets/99999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $other = User::factory()->create(['mobile' => '09129999999']);
        $ticket = $this->createTicket([], $other);

        $this->login();
        $this->getJson("/api/v1/tickets/{$ticket['id']}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    // ------------------------------------------------------------------
    // List scoping + status filter
    // ------------------------------------------------------------------

    public function test_list_shows_only_my_tickets_and_filters_by_status(): void
    {
        $mine = $this->createTicket(['title' => 'تیکت من']);

        $other = User::factory()->create(['mobile' => '09128888888']);
        $this->createTicket(['title' => 'تیکت دیگری'], $other);

        $this->login();
        $this->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.data.0.id', $mine['id'])
            ->assertJsonPath('data.data.0.title', 'تیکت من');

        $this->postJson("/api/v1/tickets/{$mine['id']}/close")->assertOk();

        $this->getJson('/api/v1/tickets?status=open')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 0);
        $this->getJson('/api/v1/tickets?status=closed')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1);

        $this->getJson('/api/v1/tickets?status=bogus')
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ------------------------------------------------------------------
    // Reply + close + reopen
    // ------------------------------------------------------------------

    public function test_reply_reopens_a_closed_ticket(): void
    {
        $ticket = $this->createTicket();
        $this->login();
        $this->postJson("/api/v1/tickets/{$ticket['id']}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $this->postJson("/api/v1/tickets/{$ticket['id']}/replies", ['body' => 'مشکل برگشت.'])
            ->assertCreated()
            ->assertJsonPath('data.ticket_status', 'open')
            ->assertJsonPath('data.message.body', 'مشکل برگشت.');

        $this->getJson("/api/v1/tickets/{$ticket['id']}")
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonCount(2, 'data.messages');
    }

    public function test_reply_validates_body_and_close_is_idempotent(): void
    {
        $ticket = $this->createTicket();
        $this->login();

        $this->postJson("/api/v1/tickets/{$ticket['id']}/replies", ['body' => ''])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->postJson("/api/v1/tickets/{$ticket['id']}/close")->assertOk();
        $this->postJson("/api/v1/tickets/{$ticket['id']}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    // ------------------------------------------------------------------
    // Attachments
    // ------------------------------------------------------------------

    public function test_create_with_attachment_stores_it_privately(): void
    {
        Storage::fake('local');
        $this->login();

        $response = $this->postJson('/api/v1/tickets', [
            'title' => 'مشکل در سفارش',
            'department_id' => $this->departmentId,
            'section' => 'سفارش',
            'body' => 'فاکتور را پیوست کردم.',
            'attachment' => UploadedFile::fake()->createWithContent('factor.pdf', 'fake-pdf-content'),
        ]);

        $response->assertCreated();
        $message = $response->json('data.messages.0');
        $this->assertSame('factor.pdf', $message['attachment']['name']);
        $this->assertSame(16, $message['attachment']['size']);
        $this->assertNotNull($message['attachment']['download_url']);

        $path = \App\Models\TicketMessage::find($message['id'])->attachment_path;
        $this->assertStringStartsWith('tickets/', $path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_attachment_rejects_oversize_and_executable_files(): void
    {
        Storage::fake('local');
        $this->login();

        // 11 MB > 10 MB limit.
        $this->postJson('/api/v1/tickets', [
            'title' => 't', 'department_id' => $this->departmentId, 'section' => 's', 'body' => 'b',
            'attachment' => UploadedFile::fake()->create('big.pdf', 11 * 1024, 'application/pdf'),
        ])->assertStatus(400)
            ->assertJsonPath('error.fields.attachment.0', 'حجم فایل حداکثر ۱۰ مگابایت باشد.');

        // Executable: not in the allowlist.
        $this->postJson('/api/v1/tickets', [
            'title' => 't', 'department_id' => $this->departmentId, 'section' => 's', 'body' => 'b',
            'attachment' => UploadedFile::fake()->create('evil.exe', 100, 'application/x-msdownload'),
        ])->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_download_serves_file_to_owner_only(): void
    {
        Storage::fake('local');

        $ticket = $this->createTicket();
        $this->login();
        $reply = $this->postJson("/api/v1/tickets/{$ticket['id']}/replies", [
            'body' => 'تصویر خطا را می‌فرستم.',
            'attachment' => UploadedFile::fake()->createWithContent('error.png', 'fake-png-bytes'),
        ])->assertCreated();
        $messageId = $reply->json('data.message.id');

        $download = $this->get("/api/v1/tickets/{$ticket['id']}/attachments/{$messageId}/download");
        $download->assertOk();
        // StreamedResponse has no buffered content in tests: assert the
        // download headers + the stored bytes instead.
        $this->assertStringContainsString('error.png', $download->headers->get('Content-Disposition'));
        $storedPath = \App\Models\TicketMessage::find($messageId)->attachment_path;
        $this->assertSame('fake-png-bytes', Storage::disk('local')->get($storedPath));

        // Another user gets 403, even though the ticket exists.
        $other = User::factory()->create(['mobile' => '09127777777']);
        $this->login($other);
        $this->get("/api/v1/tickets/{$ticket['id']}/attachments/{$messageId}/download")
            ->assertForbidden();

        // Owner: unknown message → 404; message without attachment → 404.
        $this->login();
        $this->get("/api/v1/tickets/{$ticket['id']}/attachments/99999/download")->assertNotFound();
        $firstMessageId = $ticket['messages'][0]['id'];
        $this->get("/api/v1/tickets/{$ticket['id']}/attachments/{$firstMessageId}/download")->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Departments seeded
    // ------------------------------------------------------------------

    public function test_ticket_departments_are_seeded(): void
    {
        $this->assertDatabaseHas('ticket_departments', ['slug' => 'technical', 'name' => 'پشتیبانی فنی']);
        $this->assertDatabaseHas('ticket_departments', ['slug' => 'finance', 'name' => 'امور مالی']);
        $this->assertDatabaseHas('ticket_departments', ['slug' => 'sales', 'name' => 'فروش و سفارش‌ها']);
        $this->assertDatabaseHas('ticket_departments', ['slug' => 'general', 'name' => 'عمومی']);
        $this->assertEquals(4, TicketDepartment::count());
    }
}
