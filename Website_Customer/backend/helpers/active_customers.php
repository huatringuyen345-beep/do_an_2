<?php

const ACTIVE_CUSTOMER_TTL_SECONDS = 300;

function active_customer_presence_key(): ?string
{
    if (($_SESSION['account']['role'] ?? '') !== 'khach_hang') {
        return null;
    }

    if (!isset($_SESSION['active_customer_presence'])
        || !is_string($_SESSION['active_customer_presence'])
        || !preg_match('/^[a-f0-9]{64}$/', $_SESSION['active_customer_presence'])) {
        $_SESSION['active_customer_presence'] = bin2hex(random_bytes(32));
    }

    return hash('sha256', $_SESSION['active_customer_presence']);
}

function update_active_customer_registry(?string $presenceKey, bool $remove = false): int
{
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tai_nguyen_active_customers.json';
    $file = @fopen($path, 'c+');
    if ($file === false) {
        throw new RuntimeException('Không mở được bộ đếm khách đang hoạt động.');
    }
    if (!flock($file, LOCK_EX)) {
        fclose($file);
        throw new RuntimeException('Không khóa được bộ đếm khách đang hoạt động.');
    }

    try {
        rewind($file);
        $contents = stream_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('Không đọc được bộ đếm khách đang hoạt động.');
        }

        $entries = $contents === '' ? [] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($entries)) {
            throw new RuntimeException('Dữ liệu bộ đếm khách đang hoạt động không hợp lệ.');
        }

        $cutoff = time() - ACTIVE_CUSTOMER_TTL_SECONDS;
        foreach ($entries as $key => $lastSeen) {
            if (!is_string($key) || !is_int($lastSeen) || $lastSeen < $cutoff) {
                unset($entries[$key]);
            }
        }

        if ($presenceKey !== null) {
            if ($remove) {
                unset($entries[$presenceKey]);
            } else {
                $entries[$presenceKey] = time();
            }
        }

        $encoded = json_encode($entries, JSON_THROW_ON_ERROR);
        rewind($file);
        if (!ftruncate($file, 0)) {
            throw new RuntimeException('Không thể làm mới bộ đếm khách đang hoạt động.');
        }
        $written = fwrite($file, $encoded);
        if ($written !== strlen($encoded) || !fflush($file)) {
            throw new RuntimeException('Không thể lưu bộ đếm khách đang hoạt động.');
        }

        return count($entries);
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}

function active_customer_count(): int
{
    if (array_key_exists('active_customer_count_cache', $GLOBALS)) {
        return $GLOBALS['active_customer_count_cache'];
    }

    $GLOBALS['active_customer_count_cache'] = update_active_customer_registry(active_customer_presence_key());

    return $GLOBALS['active_customer_count_cache'];
}

function record_active_customer_activity(): void
{
    if (($_SESSION['account']['role'] ?? '') === 'khach_hang') {
        active_customer_count();
    }
}

function forget_active_customer_activity(): void
{
    $presenceKey = active_customer_presence_key();
    if ($presenceKey === null) {
        return;
    }

    $GLOBALS['active_customer_count_cache'] = update_active_customer_registry($presenceKey, true);
    unset($_SESSION['active_customer_presence']);
}
