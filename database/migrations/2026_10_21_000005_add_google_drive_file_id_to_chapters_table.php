<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->string('google_drive_file_id')->nullable()->after('audio_url')->index();
            $table->unsignedBigInteger('audio_size_bytes')->nullable()->after('audio_duration');
        });
    }

    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropIndex(['google_drive_file_id']);
            $table->dropColumn(['google_drive_file_id', 'audio_size_bytes']);
        });
    }
};
