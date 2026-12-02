<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// What was "received" (a reply, a page visit, a receipt) becomes "read"; "received" now means no bounce for a while after
// sending. The table is created from DeliveryStatus::cases(), so only existing MySQL/MariaDB enum columns need it
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE mails MODIFY delivery_status ENUM('created','sending','sent','error','delayed','received','read') NOT NULL");
        DB::table('mails')->where('delivery_status', 'received')->update(['delivery_status' => 'read']);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('mails')->where('delivery_status', 'received')->update(['delivery_status' => 'sent']);
        DB::table('mails')->where('delivery_status', 'read')->update(['delivery_status' => 'received']);
        DB::statement("ALTER TABLE mails MODIFY delivery_status ENUM('created','sending','sent','error','delayed','received') NOT NULL");
    }
};
