<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('uploaded_by');
            $table->string('original_name');
            $table->string('encrypted_name');
            $table->bigInteger('file_size');
            $table->string('mime_type')->nullable();
            $table->string('file_hash', 64);
            $table->string('category', 50)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->string('visibility', 20)->default('private');
            $table->text('encryption_iv')->nullable();
            $table->text('encryption_auth_tag')->nullable();
            $table->unsignedInteger('access_count')->default(0);
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->longText('ai_summary')->nullable();
            $table->json('ai_tags')->nullable();
            $table->string('ai_classification')->nullable();
            $table->boolean('is_scanned')->default(false);
            $table->string('scan_status', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
            // Foreign key removed temporarily – will be added later
        });
    }

    public function down()
    {
        Schema::dropIfExists('files');
    }
};