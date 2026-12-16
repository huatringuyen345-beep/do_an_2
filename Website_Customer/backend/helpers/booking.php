<?php

/**
 * Tạo nhãn hiển thị tuyến đường xuất phát từ Bạc Liêu.
 */
function route_label(array $routeInfo): string
{
    return 'Bạc Liêu – ' . (string)($routeInfo['ten'] ?? '');
}

/**
 * Tạo cấu trúc tầng và danh sách mã ghế/giường theo loại xe và sức chứa.
 * Dùng chung cho cả kiểm tra hợp lệ ở controller lẫn dựng sơ đồ ở giao diện.
 *
 * @return array<int, array{
 *     title: string,
 *     grid_class: string,
 *     aisle_modulo: int,
 *     aisle_remainder: int,
 *     seats: array<int, array{number: int, code: string}>
 * }>
 */
function booking_seat_decks(string $type, int $capacity): array
{
    if ($capacity < 1) {
        return [];
    }

    if ($type === 'ghe') {
        $specs = [[
            'title' => 'Xe ghế ngồi (' . $capacity . ' chỗ)',
            'prefix' => 'G',
            'count' => $capacity,
            'grid_class' => 'sit',
            'aisle_modulo' => 4,
            'aisle_remainder' => 2,
        ]];
    } else {
        $lowerCount = (int)ceil($capacity / 2);
        $upperCount = (int)floor($capacity / 2);
        $specs = [
            [
                'title' => 'Tầng dưới (' . $lowerCount . ' chỗ)',
                'prefix' => 'D',
                'count' => $lowerCount,
                'grid_class' => 'bed',
                'aisle_modulo' => 3,
                'aisle_remainder' => 1,
            ],
            [
                'title' => 'Tầng trên (' . $upperCount . ' chỗ)',
                'prefix' => 'T',
                'count' => $upperCount,
                'grid_class' => 'bed',
                'aisle_modulo' => 3,
                'aisle_remainder' => 1,
            ],
        ];
    }

    $decks = [];
    foreach ($specs as $spec) {
        $seats = [];
        for ($sequenceNumber = 1; $sequenceNumber <= $spec['count']; $sequenceNumber++) {
            $seats[] = [
                'number' => $sequenceNumber,
                'code' => $spec['prefix'] . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT),
            ];
        }
        $decks[] = [
            'title' => $spec['title'],
            'grid_class' => $spec['grid_class'],
            'aisle_modulo' => $spec['aisle_modulo'],
            'aisle_remainder' => $spec['aisle_remainder'],
            'seats' => $seats,
        ];
    }

    return $decks;
}

/**
 * Lấy danh sách tất cả mã ghế/giường hợp lệ từ cấu trúc tầng.
 *
 * @param array<int, array{seats: array<int, array{code: string}>}> $decks
 * @return string[]
 */
function booking_valid_seat_codes(array $decks): array
{
    $codes = [];
    foreach ($decks as $deck) {
        foreach ($deck['seats'] as $seat) {
            $codes[] = $seat['code'];
        }
    }

    return $codes;
}
