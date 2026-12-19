<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('connected_emails', function (Blueprint $table) {
            $table->boolean('needs_reconnect')->default(false)->after('is_active');
        });

        Schema::table('outreach_logs', function (Blueprint $table) {
            $table->string('thread_id')->nullable()->after('gmail_message_id');
        });
    }

    public function down(): void
    {
        Schema::table('connected_emails', function (Blueprint $table) {
            $table->dropColumn('needs_reconnect');
        });

        Schema::table('outreach_logs', function (Blueprint $table) {
            $table->dropColumn('thread_id');
        });
    }
};
