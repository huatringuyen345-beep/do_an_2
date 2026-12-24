<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this installer from the command line.\n");
}

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';
if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    throw new InvalidArgumentException('WEBSITE_DB_NAME may contain only letters, numbers, and underscores.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($host, $username, $password);
$connection->set_charset('utf8mb4');
$connection->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$connection->select_db($database);

$tables = $connection->query("SHOW TABLES LIKE 'vai_tro'");
if (!$tables || $tables->num_rows === 0) {
    $dumpPath = __DIR__ . '/../../../database/website_tainguyen.sql';
    $dump = file_get_contents($dumpPath);
    if ($dump === false) {
        throw new RuntimeException('Could not read the initial database dump.');
    }

    $connection->multi_query($dump);
    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
        if (!$connection->more_results()) {
            break;
        }
    } while ($connection->next_result());
    if ($connection->errno) {
        throw new RuntimeException('Database import failed: ' . $connection->error);
    }
}

$existingTables = [];
$tableResult = $connection->query('SHOW TABLES');
while ($tableRow = $tableResult->fetch_row()) {
    $existingTables[$tableRow[0]] = true;
}
$tableResult->free();

$connection->query(
    "CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `migration` varchar(191) NOT NULL,
        `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$migrationBaselines = [
    '007_payment_flow.sql' => 'lich_su_thanh_toan',
    '008_recruitment_applications.sql' => 'ho_so_ung_tuyen',
    '009_admin_permissions_audit.sql' => 'quyen_nguoi_dung',
    '010_tour_content.sql' => 'tour_du_lich',
    '012_service_banners.sql' => 'dich_vu_banner',
    '013_customer_reviews.sql' => 'danh_gia',
    '015_service_hotel_stop_catalog.sql' => null,
];

foreach ([
    '007_payment_flow.sql',
    '008_recruitment_applications.sql',
    '009_admin_permissions_audit.sql',
    '010_tour_content.sql',
    '011_tour_descriptions.sql',
    '012_service_banners.sql',
    '013_customer_reviews.sql',
    '014_staff_roles.sql',
    '015_service_hotel_stop_catalog.sql',
    '016_news_word_document.sql',
    '017_route_stops_and_hotel_partners.sql',
    '018_route_stop_images.sql',
    '019_return_routes_and_tour_combos.sql',
    '020_vehicle_suppliers.sql',
    '022_customer_notifications.sql',
    '023_vehicle_fleet_groups.sql',
    '025_tour_combo_route_repairs.sql',
    '026_news_demo_images.sql',
    '027_home_service_banner_images.sql',
    '028_home_image_relevance.sql',
    '029_home_banner_links.sql',
    '030_tour_prices_and_regular_route_separation.sql',
    '031_reconcile_vehicle_seat_inventory.sql',
    '032_map_legacy_seat_codes.sql',
] as $migrationFile) {
    $migrationPath = __DIR__ . '/../../../database/migrations/' . $migrationFile;
    $migration = file_get_contents($migrationPath);
    if ($migration === false) {
        throw new RuntimeException('Could not read migration: ' . $migrationFile);
    }

    $check = $connection->prepare('SELECT 1 FROM schema_migrations WHERE migration = ?');
    $check->bind_param('s', $migrationFile);
    $check->execute();
    $alreadyApplied = $check->get_result()->num_rows > 0;
    $check->close();
    if ($alreadyApplied) {
        continue;
    }

    $baselineTable = $migrationBaselines[$migrationFile] ?? null;
    if ($baselineTable !== null && isset($existingTables[$baselineTable])) {
        $record = $connection->prepare('INSERT INTO schema_migrations (migration) VALUES (?)');
        $record->bind_param('s', $migrationFile);
        $record->execute();
        $record->close();
        echo 'Recorded existing migration baseline: ' . $migrationFile . "\n";
        continue;
    }

    $connection->multi_query($migration);
    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
        if (!$connection->more_results()) {
            break;
        }
    } while ($connection->next_result());
    if ($connection->errno) {
        throw new RuntimeException('Database migration failed: ' . $migrationFile . ' - ' . $connection->error);
    }

    $record = $connection->prepare('INSERT INTO schema_migrations (migration) VALUES (?)');
    $record->bind_param('s', $migrationFile);
    $record->execute();
    $record->close();
}

echo "Database installed and migrations applied.\n";
