<?php

return [
    // 房間資料放在哪個 cache store（正式環境建議 redis）
    'store' => env('POKER_STORE', 'redis'),

    // 房間最後一次操作後保留多久（秒）
    'ttl' => (int) env('POKER_ROOM_TTL', 86400),

    'max_members' => 100,
    'max_items' => 200,

    // 廣播內容超過這個大小就只送版本號，由前端自行抓最新狀態。
    // Reverb 的 REVERB_MAX_REQUEST_SIZE 預設是 10,000 bytes。
    'max_broadcast_bytes' => 6000,

    'default_deck' => 'fibonacci',

    'decks' => [
        'fibonacci' => ['0', '1', '2', '3', '5', '8', '13', '21', '∞', '?', '☕'],
        'modified' => ['0', '½', '1', '2', '3', '5', '8', '13', '20', '40', '100', '?', '☕'],
        'powers' => ['1', '2', '4', '8', '16', '32', '?', '☕'],
        'tshirt' => ['XS', 'S', 'M', 'L', 'XL', '?', '☕'],
    ],
];
