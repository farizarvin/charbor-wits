<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Get first user id for backfill
        $firstUserId = DB::table('users')->value('id');

        // --- bot_settings ---
        Schema::table('bot_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // Backfill existing data to first user
        if ($firstUserId) {
            DB::table('bot_settings')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }

        // Change unique key from (key) to (user_id, key)
        Schema::table('bot_settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->unique(['user_id', 'key']);
        });

        // --- knowledge_bases ---
        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        if ($firstUserId) {
            DB::table('knowledge_bases')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('bot_settings', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'key']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->unique('key');
        });

        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
