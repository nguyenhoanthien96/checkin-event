<?php
// 🛡️ HONEST HOT PATH: 15,000 RPS + REAL-TIME CHECK
//

// $redis = new Redis();
// $redis->connect('/var/run/redis/redis.sock');

// $userId = (int) $_GET['uid'];
// $ticketId = (int) $_GET['tid'];

// // --- BƯỚC 1: KIỂM TRA VÉ ĐÃ DÙNG CHƯA (Dùng BitSet để cực tiết kiệm RAM) ---
// // Giả sử mỗi ticketId là 1 bit. 1 là đã dùng, 0 là chưa.
// $alreadyUsed = $redis->getBit('used_tickets', $ticketId);

// if ($alreadyUsed) {
//     http_response_code(409); // Conflict
//     exit('Vé này đã được sử dụng!');
// }

// // --- BƯỚC 2: KIỂM TRA SỐ LƯỢNG CÒN LẠI (Nếu có giới hạn suất) ---
// $remaining = $redis->decr("slot_limit:$timeSlotId");
// if ($remaining < 0) {
//     $redis->incr("slot_limit:$timeSlotId"); // Hoàn lại slot
//     http_response_code(410); // Gone
//     exit('Suất này đã hết chỗ!');
// }

// // --- BƯỚC 3: ĐÁNH DẤU ĐÃ DÙNG VÀ ĐẨY VÀO STREAM ---
// $redis->setBit('used_tickets', $ticketId, 1);
// $redis->xAdd('checkin_stream', '*', [
//     'u' => $userId,
//     't' => $ticketId,
//     'ts' => microtime(true)
// ]);

// header('Content-Type: text/plain');
echo 'Check-in Thành Công!';
$redis = new Redis();
$redis->connect('/var/run/redis/redis.sock');
$redis->auth('123456');
$alreadyUsed = $redis->getBit('used_tickets', 0);
var_dump($alreadyUsed);
echo $redis->set("test", "2");
echo "\n";
echo $redis->get("test");
echo "\n";
echo 'end';
