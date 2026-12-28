<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Signed with the links of a participant once it is raised: the ones sent before their address was corrected
// stop working (see Participant::replaceLink)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table): void {
            $table->unsignedSmallInteger('link_version')->default(0);
        });
    }
};
