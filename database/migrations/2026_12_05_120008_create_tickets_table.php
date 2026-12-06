<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Support tickets (buyer panel). status starts 'open'.
     * 'answered' is in the enum for future support use — nothing sets it
     * in this round (no admin side).
     *
     * NOTE — shared table: another agent already ships
     * 2026_12_05_110011_create_tickets_table.php, which creates a FLAT
     * tickets table first (string department, text, file_path, Persian
     * status 'باز'). This migration therefore creates the spec-shaped
     * table only when no tickets table exists yet; when the flat table
     * is already there it adds the missing spec column (department_id
     * FK) and leaves the rest. The spec's status ENUM is then not
     * enforced at DB level (the flat table's VARCHAR stands) — status
     * values are still enforced by application validation. The parent
     * should reconcile the two shapes; until then this keeps both
     * migrations runnable in either order.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tickets')) {
            Schema::create('tickets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('ticket_departments')->restrictOnDelete();
                $table->string('title', 255);
                $table->string('section', 100);
                $table->enum('status', ['open', 'answered', 'closed'])->default('open');
                $table->timestamps();

                $table->index('user_id');
                $table->index('department_id');
                $table->index('status');
            });

            return;
        }

        if (! Schema::hasColumn('tickets', 'department_id')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->foreignId('department_id')->nullable()->after('user_id')
                    ->constrained('ticket_departments')->restrictOnDelete();
                $table->index('department_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
