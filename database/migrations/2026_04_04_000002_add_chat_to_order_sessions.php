<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('chat_id')->nullable()->after('status');
            $table->string('chat_type')->nullable()->after('chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_sessions', function (Blueprint $table) {
            $table->dropColumn(['chat_id', 'chat_type']);
        });
    }
};
