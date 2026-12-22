<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_histories', function (Blueprint $table) {
            $table->id();
            // Nullable: CyberShield tools work without logging in.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scan_type', 20)->index();      // url, file, message, qr
            $table->string('target_description');          // host/URL, file name, or "message (123 chars)"
            $table->string('risk_level', 10)->index();     // low, medium, high
            $table->unsignedSmallInteger('risk_score');    // 0-100
            $table->json('scan_result')->nullable();       // small summary only (never message text or file contents)
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_histories');
    }
};
