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
        Schema::create('users', function (Blueprint $table) {
            // Khóa chính 4 bytes (INT UNSIGNED)
            $table->increments('id');

            // VARCHAR(100)
            $table->string('fullname', 100);

            // VARCHAR(150) kèm UNIQUE Index để tìm kiếm nhanh & không trùng lặp
            $table->string('email', 150)->unique();

            // VARCHAR(20)
            $table->string('phone', 20);

            // TIMESTAMP - Tự động ghi nhận thời điểm đăng ký
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
