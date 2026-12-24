<?php

function fleet_generate_default_seat_map(mysqli $conn, int $vehicleId, int $typeId): int
{
    $typeStmt = $conn->prepare('SELECT ten_loai_xe, so_ghe FROM loai_xe WHERE ma_loai_xe = ?');
    $typeStmt->bind_param('i', $typeId);
    $typeStmt->execute();
    $vehicleType = $typeStmt->get_result()->fetch_assoc();
    $typeStmt->close();

    if (!$vehicleType || (int) $vehicleType['so_ghe'] < 1) {
        throw new InvalidArgumentException('Không tìm thấy loại xe hoặc sức chứa hợp lệ để tạo sơ đồ ghế.');
    }

    $seatCountStmt = $conn->prepare('SELECT COUNT(*) AS so_ghe FROM ghe_xe WHERE ma_xe = ?');
    $seatCountStmt->bind_param('i', $vehicleId);
    $seatCountStmt->execute();
    $existingSeats = (int) $seatCountStmt->get_result()->fetch_assoc()['so_ghe'];
    $seatCountStmt->close();
    if ($existingSeats > 0) {
        throw new InvalidArgumentException('Xe này đã có sơ đồ ghế; không tạo lại để tránh trùng ghế.');
    }

    $capacity = (int) $vehicleType['so_ghe'];
    $typeName = mb_strtolower((string) $vehicleType['ten_loai_xe'], 'UTF-8');
    $isSleeper = str_contains($typeName, 'giường') || str_contains($typeName, 'phòng');
    $insertStmt = $conn->prepare('INSERT INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
    $created = 0;

    try {
        if ($isSleeper) {
            $lowerCount = (int) ceil($capacity / 2);
            $upperCount = (int) floor($capacity / 2);
            for ($seatNumber = 1; $seatNumber <= $lowerCount; $seatNumber++) {
                $seatCode = 'D' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
                $floor = 1;
                $insertStmt->bind_param('isi', $vehicleId, $seatCode, $floor);
                $insertStmt->execute();
                $created++;
            }
            for ($seatNumber = 1; $seatNumber <= $upperCount; $seatNumber++) {
                $seatCode = 'T' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
                $floor = 2;
                $insertStmt->bind_param('isi', $vehicleId, $seatCode, $floor);
                $insertStmt->execute();
                $created++;
            }
        } else {
            for ($seatNumber = 1; $seatNumber <= $capacity; $seatNumber++) {
                $seatCode = 'G' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
                $floor = 1;
                $insertStmt->bind_param('isi', $vehicleId, $seatCode, $floor);
                $insertStmt->execute();
                $created++;
            }
        }
    } finally {
        $insertStmt->close();
    }

    return $created;
}
