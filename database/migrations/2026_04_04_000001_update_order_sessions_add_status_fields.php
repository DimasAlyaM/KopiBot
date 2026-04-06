<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_sessions', function (Blueprint $table) {
            $table->dateTime('ends_at')->nullable()->after('started_at');
            $table->dateTime('ended_at')->nullable()->after('ends_at');
            $table->unsignedBigInteger('buyer_user_id')->nullable()->after('closed_at');
            $table->string('buyer_username')->nullable()->after('buyer_user_id');
            $table->unsignedBigInteger('companion_user_id')->nullable()->after('buyer_username');
            $table->string('companion_username')->nullable()->after('companion_user_id');
            $table->string('payment_method')->nullable()->after('companion_username');
        });
    }

    public function down(): void
    {
        Schema::table('order_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'ends_at',
                'ended_at',
                'buyer_user_id',
                'buyer_username',
                'companion_user_id',
                'companion_username',
                'payment_method',
            ]);
        });
    }
};
