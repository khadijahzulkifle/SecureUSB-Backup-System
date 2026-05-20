<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encryption_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('aes_key_encrypted');   // AES key encrypted with RSA public key
            $table->text('rsa_public_key');       // RSA public key (stored in DB)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encryption_keys');
    }
};
