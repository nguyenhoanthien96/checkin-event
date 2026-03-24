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
        Schema::create('events', function (Blueprint $table) {
            // Khóa chính 2 bytes (SMALLINT UNSIGNED)
            $table->unsignedSmallInteger('id')->autoIncrement();

            // VARCHAR(200)
            $table->string('title', 200);

            // Thời gian bắt đầu và kết thúc
            $table->dateTime('start_time');
            $table->dateTime('end_time');

            // TINYINT (1 byte) - Mặc định là 1 (Active)
            $table->tinyInteger('status')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
