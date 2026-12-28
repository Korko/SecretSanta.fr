<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// In the links of the organizer panel once it is raised: the ones sent before the organizer's address was corrected
// stop working (see OrganizerEditor::correct)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draws', function (Blueprint $table): void {
            $table->unsignedSmallInteger('link_version')->default(0);
        });
    }
};
