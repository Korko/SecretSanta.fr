<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// When a delayed mail with no bounce since can be called received: the server gave up by then, or delivered it
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mails', function (Blueprint $table): void {
            $table->timestamp('retry_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mails', function (Blueprint $table): void {
            $table->dropColumn('retry_until');
        });
    }
};
