<?php

namespace Tests\Feature;

use App\Http\Controllers\AudioStreamController;
use Tests\TestCase;

class GoogleDriveStreamTest extends TestCase
{
    public function test_extract_google_drive_id_from_various_link_formats(): void
    {
        // Format 1: /file/d/{id}/view
        $link1 = 'https://drive.google.com/file/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs/view?usp=sharing';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link1));

        // Format 2: ?id={id}
        $link2 = 'https://drive.google.com/open?id=1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link2));

        // Format 3: Direct ID string
        $link3 = '1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link3));

        // Non-Google Drive URL
        $link4 = 'https://example.com/audio/sample.mp3';
        $this->assertNull(AudioStreamController::extractGoogleDriveId($link4));
    }
}
