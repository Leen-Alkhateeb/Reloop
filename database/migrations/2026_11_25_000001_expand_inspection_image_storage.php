<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE submission_images MODIFY data LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        // Keep the large binary type to avoid truncating stored inspection photos.
    }
};
