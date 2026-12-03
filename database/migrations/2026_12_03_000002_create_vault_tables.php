<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('folders')->restrictOnDelete();
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['owner_id', 'parent_id', 'name']);
        });

        Schema::create('vault_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('folders')->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_path')->unique();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->timestamps();
            $table->index(['owner_id', 'folder_id']);
        });

        Schema::create('file_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_file_id')->constrained('vault_files')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->nullable();
            $table->string('level', 10);
            $table->timestamps();
            $table->unique(['vault_file_id', 'user_id']);
            $table->unique(['vault_file_id', 'role']);
        });

        Schema::create('share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_file_id')->constrained('vault_files')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('label', 120)->nullable();
            $table->char('token_hash', 64)->unique();
            $table->string('token_hint', 8);
            $table->string('passphrase_hash')->nullable();
            $table->timestamp('expires_at');
            $table->unsignedInteger('max_downloads')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['vault_file_id', 'revoked_at']);
        });

        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_file_id')->nullable()->constrained('vault_files')->nullOnDelete();
            $table->string('file_name')->nullable();
            $table->foreignId('share_link_id')->nullable()->constrained('share_links')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            $table->string('outcome', 10);
            $table->string('reason', 40)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['vault_file_id', 'created_at']);
            $table->index(['outcome', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
        Schema::dropIfExists('share_links');
        Schema::dropIfExists('file_permissions');
        Schema::dropIfExists('vault_files');
        Schema::dropIfExists('folders');
    }
};
