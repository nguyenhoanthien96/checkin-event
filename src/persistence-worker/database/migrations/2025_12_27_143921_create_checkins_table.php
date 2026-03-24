<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('checkins', function (Blueprint $table) {
            // Khóa ngoại tham chiếu sang users.id (4 bytes)
            $table->unsignedInteger('user_id');

            // Khóa ngoại tham chiếu sang events.id (2 bytes)
            $table->unsignedSmallInteger('event_id');

            // TIMESTAMP (4 bytes)
            $table->timestamp('checked_at')->useCurrent();

            // THIẾT LẬP PRIMARY KEY TRÊN 2 CỘT
            $table->primary(['event_id', 'user_id']);

            // Ràng buộc khóa ngoại để bảo toàn dữ liệu
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('event_id')->references('id')->on('events')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkins');
    }
};
