<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('encryption_key_id')->nullable()->constrained('encryption_keys')->onDelete('set null');
            $table->string('file_name');
            $table->string('file_size')->nullable();
            $table->string('destination')->default('USB Drive');
            $table->enum('encryption_status', ['encrypted', 'decrypted', 'pending'])->default('pending');
            $table->enum('status', ['success', 'failed', 'in_progress'])->default('success');
            $table->string('encrypted_file_path')->nullable(); // path to .enc file on USB/server
            $table->timestamp('backup_time')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
