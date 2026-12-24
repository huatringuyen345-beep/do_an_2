<?php
$servername = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$dbname = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

if (!preg_match('/^[A-Za-z0-9_]+$/', $dbname)) {
    throw new InvalidArgumentException('WEBSITE_DB_NAME may contain only letters, numbers, and underscores.');
}

/**
 * Nạp schema khởi tạo nếu database chưa có bảng vai_tro (ví dụ sau khi tạo DB mới trống).
 */
function admin_initialize_empty_database(mysqli $connection): void
{
    $chk = $connection->query("SHOW TABLES LIKE 'vai_tro'");
    $hasRolesTable = $chk && $chk->num_rows > 0;
    if ($chk) {
        $chk->free();
    }
    if ($hasRolesTable) {
        return;
    }

    $sqlFile = __DIR__ . '/../../database/website_tainguyen.sql';
    if (!file_exists($sqlFile)) {
        throw new RuntimeException('Database schema file was not found: ' . $sqlFile);
    }
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException('Database schema file could not be read: ' . $sqlFile);
    }

    $connection->multi_query($sql);
    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
        if (!$connection->more_results()) {
            break;
        }
    } while ($connection->next_result());

    if ($connection->errno) {
        throw new RuntimeException('Database schema import failed: ' . $connection->error);
    }
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        $conn->set_charset('utf8mb4');
        $conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        admin_initialize_empty_database($conn);
    } catch (Throwable $e) {
        // Nếu DB chưa tồn tại trên MySQL, thử tạo và nạp schema trong thư mục database.
        try {
            $temp = new mysqli($servername, $username, $password);
            $temp->set_charset('utf8mb4');
            $temp->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $temp->select_db($dbname);
            admin_initialize_empty_database($temp);
            $conn = $temp;
        } catch (Throwable $ex) {
            $conn = null;
            error_log('Database connection error: ' . $ex->getMessage());
        }
    }
}
