<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Asked on /fix with the link of a participant: replaces the address of the organizer half an hour later
// (see ChangeOrganizerEmail)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draws', function (Blueprint $table): void {
            $table->text('pending_organizer_email')->nullable();
            $table->timestamp('pending_organizer_email_at')->nullable();
        });
    }
};
