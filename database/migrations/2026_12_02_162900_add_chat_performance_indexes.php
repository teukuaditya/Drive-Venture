<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            Schema::table('messages', function (Blueprint $table) {
                $table->index(['conversation_id', 'is_admin', 'created_at'], 'messages_conv_admin_created_idx');
            });
        } catch (\Throwable $e) {
            // index may already exist
        }

        try {
            Schema::table('conversations', function (Blueprint $table) {
                $table->index(['last_message_at'], 'conversations_last_message_at_idx');
            });
        } catch (\Throwable $e) {
            // index may already exist
        }
    }

    public function down(): void
    {
        try {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropIndex('messages_conv_admin_created_idx');
            });
        } catch (\Throwable $e) {
        }
        try {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropIndex('conversations_last_message_at_idx');
            });
        } catch (\Throwable $e) {
        }
    }
};
