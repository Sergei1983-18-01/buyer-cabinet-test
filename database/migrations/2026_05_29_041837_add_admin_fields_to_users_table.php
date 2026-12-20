<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('password');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('middle_name')->nullable()->after('last_name');
            $table->string('phone')->nullable()->unique()->after('middle_name');
            $table->string('gender')->nullable()->after('phone');
            $table->string('avatar')->nullable()->after('gender');
            $table->boolean('is_active')->default(true)->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('telegram_id')->nullable()->index()->after('last_login_at');
            $table->string('telegram_username')->nullable()->after('telegram_id');
            $table->string('telegram_first_name')->nullable()->after('telegram_username');
            $table->string('telegram_last_name')->nullable()->after('telegram_first_name');
            $table->string('telegram_photo_url')->nullable()->after('telegram_last_name');
            $table->timestamp('telegram_bot_connected_at')->nullable()->after('telegram_photo_url');
            $table->string('telegram_channel_id')->nullable()->index()->after('telegram_bot_connected_at');
            $table->string('telegram_channel_username')->nullable()->after('telegram_channel_id');
            $table->string('telegram_channel_title')->nullable()->after('telegram_channel_username');
            $table->timestamp('telegram_channel_connected_at')->nullable()->after('telegram_channel_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropIndex(['telegram_id']);
            $table->dropIndex(['telegram_channel_id']);
            $table->dropColumn([
                'first_name',
                'last_name',
                'middle_name',
                'phone',
                'gender',
                'avatar',
                'is_active',
                'last_login_at',
                'telegram_id',
                'telegram_username',
                'telegram_first_name',
                'telegram_last_name',
                'telegram_photo_url',
                'telegram_bot_connected_at',
                'telegram_channel_id',
                'telegram_channel_username',
                'telegram_channel_title',
                'telegram_channel_connected_at',
            ]);
        });
    }
};
