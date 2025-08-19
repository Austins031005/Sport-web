<?php
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use SportWeb\Chat;

// Autoload từ Composer
require dirname(__DIR__) . '/vendor/autoload.php';
// Thêm class Chat vào autoload
require_once __DIR__ . '/Chat.php';

// Tạo WebSocket server với lớp Chat mới
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new Chat()
        )
    ),
    8080
);
echo "WebSocket server đang chạy tại cổng 8080...\n";
$server->run(); 