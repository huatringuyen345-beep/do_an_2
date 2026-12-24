<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_CUSTOMERS = 20;
const MAX_STAFF = 4;
const MAX_REQUESTS_PER_BOT = 20;

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function isLoopback(string $address): bool
{
    return in_array(strtolower($address), ['localhost', '127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
}

function getBaseUrl(): string
{
    $configured = getenv('BASE_URL');
    if ($configured !== false && trim($configured) !== '') {
        $parts = parse_url(trim($configured));
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? '') !== 'http'
            || !isLoopback((string) ($parts['host'] ?? ''))
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            respond(['error' => 'BASE_URL phải là địa chỉ HTTP nội bộ trên localhost.'], 500);
        }

        return rtrim(trim($configured), '/');
    }

    $hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? '127.0.0.1');
    $hostParts = parse_url('http://' . $hostHeader);
    if (!is_array($hostParts) || !isLoopback((string) ($hostParts['host'] ?? ''))) {
        respond(['error' => 'Chỉ mở dashboard từ localhost.'], 403);
    }

    $host = strtolower((string) $hostParts['host']);
    $authority = str_contains($host, ':') ? '[' . $host . ']' : $host;
    if (isset($hostParts['port'])) {
        $authority .= ':' . $hostParts['port'];
    }
    $projectPath = dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/tools/load-test/api.php'), 3);
    if ($projectPath === '.' || $projectPath === DIRECTORY_SEPARATOR) {
        $projectPath = '';
    }

    return 'http://' . $authority . rtrim(str_replace('\\', '/', $projectPath), '/');
}

function readBody(): array
{
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
        respond(['error' => 'Yêu cầu phải có nội dung JSON hợp lệ.'], 400);
    }

    return $decoded;
}

function beginSession(): void
{
    session_name('load_test_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function runLeasePaths(array $database): array
{
    $backupPath = backupPaths($database)['file'];

    return ['file' => $backupPath . '.run.json', 'lock' => $backupPath . '.run.lock'];
}

function withDatabaseRunLock(array $database, callable $operation): mixed
{
    backupDirectory();
    $lockPath = runLeasePaths($database)['lock'];
    $lock = fopen($lockPath, 'c+b');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Không khóa được trạng thái lượt bot.');
    }

    try {
        return $operation();
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function loadDatabaseRunLease(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $contents = file_get_contents($path);
    $lease = $contents === false ? null : json_decode($contents, true);
    if (!is_array($lease) || !is_string($lease['token'] ?? null)
        || !is_int($lease['expiresAt'] ?? null) || $lease['expiresAt'] < time()) {
        removeFileIfPresent($path);
        return null;
    }

    return $lease;
}

function activeDatabaseRun(array $database): ?array
{
    return withDatabaseRunLock($database, static function () use ($database): ?array {
        $paths = runLeasePaths($database);

        return loadDatabaseRunLease($paths['file']);
    });
}

function reserveDatabaseRun(array $database, string $token, int $expiresAt): bool
{
    return withDatabaseRunLock($database, static function () use ($database, $token, $expiresAt): bool {
        $paths = runLeasePaths($database);
        if (loadDatabaseRunLease($paths['file']) !== null) {
            return false;
        }

        $contents = json_encode(['token' => $token, 'expiresAt' => $expiresAt]);
        if ($contents === false || file_put_contents($paths['file'], $contents, LOCK_EX) === false) {
            throw new RuntimeException('Không ghi được khóa lượt bot.');
        }

        return true;
    });
}

function refreshDatabaseRunLease(array $database, string $token, int $expiresAt): bool
{
    return withDatabaseRunLock($database, static function () use ($database, $token, $expiresAt): bool {
        $paths = runLeasePaths($database);
        $lease = loadDatabaseRunLease($paths['file']);
        if ($lease === null || !hash_equals($lease['token'], $token)) {
            return false;
        }

        $contents = json_encode(['token' => $token, 'expiresAt' => $expiresAt]);
        if ($contents === false || file_put_contents($paths['file'], $contents, LOCK_EX) === false) {
            throw new RuntimeException('Không gia hạn được khóa lượt bot.');
        }

        return true;
    });
}

function releaseDatabaseRun(array $database, string $token, bool $cooldown = false): bool
{
    return withDatabaseRunLock($database, static function () use ($database, $token, $cooldown): bool {
        $paths = runLeasePaths($database);
        $lease = loadDatabaseRunLease($paths['file']);
        if ($lease === null) {
            return true;
        }
        if (!hash_equals($lease['token'], $token)) {
            return false;
        }

        if ($cooldown) {
            $lease['expiresAt'] = time() + 35;
            $contents = json_encode($lease);
            if ($contents === false || file_put_contents($paths['file'], $contents, LOCK_EX) === false) {
                throw new RuntimeException('Không thể chờ các request bot đang xử lý kết thúc.');
            }

            return true;
        }

        return !is_file($paths['file']) || unlink($paths['file']);
    });
}

function readRun(array $body, array $database): array
{
    beginSession();
    $run = $_SESSION['load_test_run'] ?? null;
    if (
        !is_array($run)
        || empty($run['active'])
        || ($run['expiresAt'] ?? 0) < time()
        || !isset($body['runToken'])
        || !is_string($body['runToken'])
        || !hash_equals((string) $run['token'], $body['runToken'])
    ) {
        session_write_close();
        respond(['error' => 'Không có lượt thử nghiệm đang chạy. Hãy bắt đầu lượt mới.'], 409);
    }
    $lease = activeDatabaseRun($database);
    if ($lease === null || !hash_equals((string) $run['token'], $lease['token'])) {
        session_write_close();
        respond(['error' => 'Lượt bot không còn giữ khóa database. Hãy bắt đầu lượt mới.'], 409);
    }

    return $run;
}

function getLocalDatabaseConfig(): ?array
{
    $host = strtolower(trim((string) (getenv('WEBSITE_DB_HOST') ?: '127.0.0.1')));
    $database = (string) (getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen');
    if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        || preg_match('/^[A-Za-z0-9_]+$/', $database) !== 1) {
        return null;
    }

    return [
        'host' => $host,
        'user' => (string) (getenv('WEBSITE_DB_USER') ?: 'root'),
        'password' => (string) (getenv('WEBSITE_DB_PASSWORD') ?: ''),
        'database' => $database,
    ];
}

function backupDirectoryPath(): string
{
    return dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'load-test-backups';
}

function backupDirectory(): string
{
    $directory = backupDirectoryPath();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Không tạo được thư mục backup cục bộ.');
    }

    return $directory;
}

function backupPaths(array $database): array
{
    $key = hash('sha256', $database['database']);
    $prefix = backupDirectoryPath() . DIRECTORY_SEPARATOR . 'baseline-' . $key;

    return ['file' => $prefix . '.sql', 'checksum' => $prefix . '.sha256'];
}

function backupAvailable(array $database): bool
{
    $paths = backupPaths($database);

    return is_file($paths['file'])
        && filesize($paths['file']) > 0
        && is_file($paths['checksum'])
        && filesize($paths['checksum']) > 0;
}

function databaseTool(string $tool): string
{
    $environmentName = $tool === 'mysqldump' ? 'MYSQLDUMP_BINARY' : 'MYSQL_BINARY';
    $configured = getenv($environmentName);
    if ($configured !== false && trim($configured) !== '') {
        $path = realpath(trim($configured));
        if ($path === false || !is_file($path)) {
            throw new RuntimeException($environmentName . ' không trỏ tới file thực thi hợp lệ.');
        }

        return $path;
    }

    $executable = PHP_OS_FAMILY === 'Windows' ? $tool . '.exe' : $tool;
    $xamppRoot = dirname(__DIR__, 4);
    $path = $xamppRoot . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin'
        . DIRECTORY_SEPARATOR . $executable;
    if (!is_file($path)) {
        throw new RuntimeException('Không tìm thấy ' . $executable . '. Cấu hình ' . $environmentName . ' trong Apache.');
    }

    return $path;
}

function mysqlOptionValue(string $value): string
{
    return '"' . str_replace(
        ["\\", '"', "\r", "\n"],
        ["\\\\", '\\"', '\\r', '\\n'],
        $value
    ) . '"';
}

function createMysqlOptionsFile(array $database): string
{
    $path = tempnam(sys_get_temp_dir(), 'load-test-mysql-');
    if ($path === false) {
        throw new RuntimeException('Không tạo được file cấu hình tạm cho MySQL.');
    }

    $contents = "[client]\n"
        . 'host=' . mysqlOptionValue($database['host']) . "\n"
        . 'user=' . mysqlOptionValue($database['user']) . "\n"
        . 'password=' . mysqlOptionValue($database['password']) . "\n";
    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        unlink($path);
        throw new RuntimeException('Không ghi được file cấu hình tạm cho MySQL.');
    }
    if (PHP_OS_FAMILY !== 'Windows') {
        chmod($path, 0600);
    }

    return $path;
}

function runDatabaseTool(array $command, ?string $inputPath, ?string $outputPath, string $errorPath): void
{
    $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $descriptors = [
        0 => ['file', $inputPath ?? $nullDevice, 'r'],
        1 => ['file', $outputPath ?? $nullDevice, 'w'],
        2 => ['file', $errorPath, 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Không thể khởi chạy tiện ích MySQL.');
    }

    $exitCode = proc_close($process);
    $detail = trim((string) file_get_contents($errorPath));
    if ($exitCode !== 0) {
        throw new RuntimeException($detail !== '' ? $detail : 'Tiện ích MySQL kết thúc với mã ' . $exitCode . '.');
    }
}

function withBackupLock(array $database, callable $operation): mixed
{
    $directory = backupDirectory();
    $lockPath = backupPaths($database)['file'] . '.lock';
    $lock = fopen($lockPath, 'c+b');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Không khóa được thao tác backup database.');
    }

    try {
        return $operation();
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function removeFileIfPresent(string $path): void
{
    if (is_file($path) && !unlink($path)) {
        throw new RuntimeException('Không xóa được file tạm ' . basename($path) . '.');
    }
}

function createBaselineBackup(array $database): void
{
    withBackupLock($database, static function () use ($database): void {
        $directory = backupDirectory();
        $paths = backupPaths($database);
        $temporaryBackup = null;
        $temporaryChecksum = null;
        $optionsPath = null;
        $errorPath = null;

        try {
            $temporaryBackup = tempnam($directory, 'baseline-');
            $temporaryChecksum = tempnam($directory, 'checksum-');
            $optionsPath = createMysqlOptionsFile($database);
            $errorPath = tempnam(sys_get_temp_dir(), 'load-test-mysql-error-');
            if ($temporaryBackup === false || $temporaryChecksum === false || $errorPath === false) {
                throw new RuntimeException('Không tạo được file tạm để sao lưu database.');
            }

            runDatabaseTool([
                databaseTool('mysqldump'),
                '--defaults-extra-file=' . $optionsPath,
                '--single-transaction',
                '--routines',
                '--events',
                '--triggers',
                '--hex-blob',
                '--add-drop-database',
                '--databases',
                $database['database'],
            ], null, $temporaryBackup, $errorPath);

            $checksum = hash_file('sha256', $temporaryBackup);
            if ($checksum === false || filesize($temporaryBackup) === 0
                || file_put_contents($temporaryChecksum, $checksum . PHP_EOL, LOCK_EX) === false) {
                throw new RuntimeException('File backup rỗng hoặc không tạo được checksum.');
            }

            $oldBackup = $paths['file'] . '.previous';
            $oldChecksum = $paths['checksum'] . '.previous';
            removeFileIfPresent($oldBackup);
            removeFileIfPresent($oldChecksum);
            $hadBackup = is_file($paths['file']);
            $hadChecksum = is_file($paths['checksum']);
            if ($hadBackup && !rename($paths['file'], $oldBackup)) {
                throw new RuntimeException('Không thể thay thế bản backup chuẩn hiện tại.');
            }
            if ($hadChecksum && !rename($paths['checksum'], $oldChecksum)) {
                if ($hadBackup) {
                    rename($oldBackup, $paths['file']);
                }
                throw new RuntimeException('Không thể thay thế checksum của backup hiện tại.');
            }

            try {
                if (!rename($temporaryBackup, $paths['file'])
                    || !rename($temporaryChecksum, $paths['checksum'])) {
                    throw new RuntimeException('Không thể lưu bản backup mới.');
                }
            } catch (Throwable $error) {
                removeFileIfPresent($paths['file']);
                removeFileIfPresent($paths['checksum']);
                if ($hadBackup) {
                    rename($oldBackup, $paths['file']);
                }
                if ($hadChecksum) {
                    rename($oldChecksum, $paths['checksum']);
                }
                throw $error;
            }

            removeFileIfPresent($oldBackup);
            removeFileIfPresent($oldChecksum);
        } finally {
            foreach ([$temporaryBackup, $temporaryChecksum, $optionsPath, $errorPath] as $temporaryPath) {
                if (is_string($temporaryPath) && is_file($temporaryPath) && !unlink($temporaryPath)) {
                    error_log('Could not remove temporary load-test backup file: ' . basename($temporaryPath));
                }
            }
        }
    });
}

function restoreBaselineBackup(array $database): void
{
    withBackupLock($database, static function () use ($database): void {
        $paths = backupPaths($database);
        if (!is_file($paths['file']) || !is_file($paths['checksum'])) {
            throw new RuntimeException('Chưa có backup chuẩn. Hãy tạo backup trước.');
        }

        $expectedChecksum = trim((string) file_get_contents($paths['checksum']));
        $actualChecksum = hash_file('sha256', $paths['file']);
        if ($actualChecksum === false || preg_match('/^[a-f0-9]{64}$/', $expectedChecksum) !== 1
            || !hash_equals($expectedChecksum, $actualChecksum)) {
            throw new RuntimeException('Backup bị thiếu hoặc checksum không khớp; database chưa được thay đổi.');
        }

        $optionsPath = createMysqlOptionsFile($database);
        $errorPath = tempnam(sys_get_temp_dir(), 'load-test-mysql-error-');
        if ($errorPath === false) {
            if (!unlink($optionsPath)) {
                error_log('Could not remove temporary MySQL options file after restore setup failed.');
            }
            throw new RuntimeException('Không tạo được file tạm để khôi phục database.');
        }

        try {
            runDatabaseTool([
                databaseTool('mysql'),
                '--defaults-extra-file=' . $optionsPath,
                '--default-character-set=utf8mb4',
            ], $paths['file'], null, $errorPath);
        } finally {
            removeFileIfPresent($optionsPath);
            removeFileIfPresent($errorPath);
        }
    });
}

function activeRunInSession(): bool
{
    $run = $_SESSION['load_test_run'] ?? null;

    return is_array($run) && !empty($run['active']) && ($run['expiresAt'] ?? 0) >= time();
}

if (!isLoopback((string) ($_SERVER['REMOTE_ADDR'] ?? ''))) {
    respond(['error' => 'This test API is available only from localhost.'], 403);
}

$baseUrl = getBaseUrl();
$allowDemoWrites = getenv('ALLOW_DEMO_WRITES') === '1';
$action = (string) ($_GET['action'] ?? '');

if ($action === 'config' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $database = getLocalDatabaseConfig();
    $paths = $database === null ? null : backupPaths($database);
    $backupFile = $paths['file'] ?? '';
    respond([
        'base' => $baseUrl,
        'allowDemoWrites' => $allowDemoWrites,
        'maxCustomers' => MAX_CUSTOMERS,
        'maxStaff' => MAX_STAFF,
        'databaseManageable' => $database !== null,
        'databaseName' => $database['database'] ?? null,
        'backupAvailable' => $database !== null && backupAvailable($database),
        'backupCreatedAt' => $backupFile !== '' && is_file($backupFile) ? date(DATE_ATOM, (int) filemtime($backupFile)) : null,
        'runActive' => $database !== null && activeDatabaseRun($database) !== null,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'API này yêu cầu phương thức POST.'], 405);
}

$body = readBody();

if ($action === 'backup' || $action === 'restore') {
    if (!$allowDemoWrites) {
        respond(['error' => 'Thao tác database đang khóa. Chỉ bật ALLOW_DEMO_WRITES=1 cho database thử nghiệm local.'], 403);
    }
    if (($body['confirmLocalDataWrites'] ?? false) !== true) {
        respond(['error' => 'Hãy xác nhận đây là database thử nghiệm local.'], 400);
    }
    $database = getLocalDatabaseConfig();
    if ($database === null) {
        respond(['error' => 'Backup/khôi phục chỉ hỗ trợ database có host localhost và tên database hợp lệ.'], 403);
    }
    if ($action === 'backup' && backupAvailable($database)
        && ($body['confirmReplaceBackup'] ?? false) !== true) {
        respond(['error' => 'Hãy xác nhận thay thế backup chuẩn hiện tại.'], 400);
    }
    if ($action === 'restore' && ($body['confirmRestoreDatabase'] ?? false) !== true) {
        respond(['error' => 'Hãy xác nhận khôi phục toàn bộ database từ backup.'], 400);
    }

    beginSession();
    if (activeRunInSession()) {
        session_write_close();
        respond(['error' => 'Không thể backup/khôi phục khi bot đang chạy.'], 409);
    }

    try {
        if (activeDatabaseRun($database) !== null) {
            session_write_close();
            respond(['error' => 'Một lượt bot đang chạy ở phiên khác; hãy đợi lượt đó kết thúc trước.'], 409);
        }
        if ($action === 'backup') {
            createBaselineBackup($database);
            session_write_close();
            respond(['ok' => true, 'message' => 'Đã tạo backup chuẩn từ database hiện tại.']);
        }

        restoreBaselineBackup($database);
        session_write_close();
        respond(['ok' => true, 'message' => 'Đã khôi phục toàn bộ database từ backup chuẩn.']);
    } catch (Throwable $error) {
        session_write_close();
        error_log('Load-test ' . $action . ' failed: ' . $error->getMessage());
        respond(['error' => 'Không thể ' . ($action === 'backup' ? 'tạo backup' : 'khôi phục database') . ': ' . $error->getMessage()], 500);
    }
}

if ($action === 'start') {
    if (!$allowDemoWrites) {
        respond(['error' => 'Hãy bật ALLOW_DEMO_WRITES=1 trong cấu hình Apache cho database thử nghiệm local.'], 403);
    }
    if (($body['confirmLocalDataWrites'] ?? false) !== true) {
        respond(['error' => 'Hãy xác nhận đây là database thử nghiệm có thể xóa.'], 400);
    }
    if (($body['restoreFromBackup'] ?? false) !== true) {
        respond(['error' => 'Mỗi lượt chạy phải khôi phục database từ backup chuẩn trước.'], 400);
    }
    if (($body['confirmRestoreDatabase'] ?? false) !== true) {
        respond(['error' => 'Hãy xác nhận khôi phục toàn bộ database trước khi chạy bot.'], 400);
    }
    $database = getLocalDatabaseConfig();
    if ($database === null) {
        respond(['error' => 'Khôi phục chỉ hỗ trợ database có host localhost và tên database hợp lệ.'], 403);
    }
    if (!backupAvailable($database)) {
        respond(['error' => 'Chưa có backup chuẩn hợp lệ. Hãy tạo backup trước khi chạy bot.'], 409);
    }

    $customers = filter_var($body['customers'] ?? null, FILTER_VALIDATE_INT);
    $staff = filter_var($body['staff'] ?? null, FILTER_VALIDATE_INT);
    if ($customers === false || $customers < 1 || $customers > MAX_CUSTOMERS
        || $staff === false || $staff < 0 || $staff > MAX_STAFF) {
        respond(['error' => 'Giới hạn: 1-20 khách hàng và 0-4 nhân viên.'], 400);
    }
    if ($staff >= 1 && (!getenv('LOAD_TEST_STAFF_EMAIL') || !getenv('LOAD_TEST_STAFF_PASSWORD'))) {
        respond(['error' => 'Hãy cấu hình LOAD_TEST_STAFF_EMAIL và LOAD_TEST_STAFF_PASSWORD trong Apache để chạy bot nhân viên.'], 400);
    }

    beginSession();
    $existingRun = $_SESSION['load_test_run'] ?? null;
    if (is_array($existingRun) && !empty($existingRun['active']) && ($existingRun['expiresAt'] ?? 0) >= time()) {
        session_write_close();
        respond(['error' => 'Đã có một lượt thử nghiệm đang chạy trong phiên trình duyệt này.'], 409);
    }
    $token = bin2hex(random_bytes(24));
    $expiresAt = time() + 1800;
    try {
        if (!reserveDatabaseRun($database, $token, $expiresAt)) {
            session_write_close();
            respond(['error' => 'Một lượt bot đang chạy ở phiên khác; hãy đợi lượt đó kết thúc trước.'], 409);
        }
        restoreBaselineBackup($database);
    } catch (Throwable $error) {
        try {
            releaseDatabaseRun($database, $token);
        } catch (Throwable $releaseError) {
            error_log('Load-test run lock release failed: ' . $releaseError->getMessage());
        }
        session_write_close();
        error_log('Load-test pre-run restore failed: ' . $error->getMessage());
        respond(['error' => 'Không thể khôi phục database trước khi chạy bot: ' . $error->getMessage()], 500);
    }

    $bots = [];
    for ($i = 1; $i <= $customers; $i++) {
        $bots['K' . $i] = 'customer';
    }
    for ($i = 1; $i <= $staff; $i++) {
        $bots['NV' . $i] = 'staff';
    }
    $_SESSION['load_test_run'] = [
        'token' => $token,
        'active' => true,
        'expiresAt' => $expiresAt,
        'bots' => $bots,
        'requests' => array_fill_keys(array_keys($bots), 0),
        'completed' => [],
    ];
    session_write_close();
    respond(['ok' => true, 'runToken' => $token]);
}

if ($action === 'stop' || $action === 'done') {
    $database = getLocalDatabaseConfig();
    if ($database === null) {
        respond(['error' => 'Lượt bot chỉ hoạt động với database local hợp lệ.'], 403);
    }
    $run = readRun($body, $database);
    $botId = (string) ($body['botId'] ?? '');
    $releaseRun = false;
    if ($action === 'done') {
        if (!isset($run['bots'][$botId])) {
            session_write_close();
            respond(['error' => 'Không nhận diện được bot thử nghiệm.'], 400);
        }
        $_SESSION['load_test_run']['completed'][$botId] = true;
        if (count($_SESSION['load_test_run']['completed']) >= count($run['bots'])) {
            $_SESSION['load_test_run']['active'] = false;
            $releaseRun = true;
        }
    } else {
        $_SESSION['load_test_run']['active'] = false;
        $releaseRun = true;
    }
    session_write_close();
    if ($releaseRun) {
        try {
            if (!releaseDatabaseRun($database, $run['token'], $action === 'stop')) {
                respond(['error' => 'Không thể giải phóng khóa lượt bot; thử lại trước khi chạy lượt mới.'], 500);
            }
        } catch (Throwable $error) {
            error_log('Load-test run lock release failed: ' . $error->getMessage());
            respond(['error' => 'Không thể giải phóng khóa lượt bot: ' . $error->getMessage()], 500);
        }
    }
    respond(['ok' => true, 'cooldownSeconds' => $action === 'stop' ? 35 : 0]);
}

if ($action !== 'proxy') {
    respond(['error' => 'Không nhận diện được thao tác API.'], 404);
}
if (!$allowDemoWrites || ($body['confirmLocalDataWrites'] ?? false) !== true) {
    respond(['error' => 'Đang khóa ghi dữ liệu. Bật ALLOW_DEMO_WRITES=1 và xác nhận database thử nghiệm.'], 403);
}

$database = getLocalDatabaseConfig();
if ($database === null) {
    respond(['error' => 'Lượt bot chỉ hoạt động với database local hợp lệ.'], 403);
}
$run = readRun($body, $database);
$botId = (string) ($body['botId'] ?? '');
$kind = (string) ($body['kind'] ?? '');
$method = strtoupper((string) ($body['method'] ?? ''));
$path = (string) ($body['path'] ?? '');
$parsedPath = parse_url($path);
if (!is_array($parsedPath)) {
    session_write_close();
    respond(['error' => 'Đường dẫn này không nằm trong danh sách thử nghiệm local được phép.'], 400);
}
$query = [];
parse_str((string) ($parsedPath['query'] ?? ''), $query);
$allowedPaths = [
    '/Website_Customer/pages/Login.php',
    '/Website_Customer/pages/DatVe.php',
    '/Website_Customer/pages/ThanhToan.php',
    '/Website_Customer/pages/LienHe.php',
    '/Website_Customer/pages/Index.php',
    '/Website_Customer/pages/LichTrinh.php',
    '/Website_Customer/pages/DichVu.php',
    '/Website_Customer/pages/TinTuc.php',
    '/Website_Customer/pages/HoTro.php',
    '/Website_Customer/pages/DanhGia.php',
    '/Website_Manage/admin/modules/payments/payments.php',
    '/Website_Manage/admin/modules/trips/trips.php',
    '/Website_Manage/admin/modules/services/services.php',
    '/Website_Manage/admin/modules/news/news.php',
];

if (!isset($run['bots'][$botId]) || $run['bots'][$botId] !== $kind) {
    session_write_close();
    respond(['error' => 'Không nhận diện được bot thử nghiệm.'], 400);
}
if (!in_array($method, ['GET', 'POST'], true)
    || !in_array(rawurldecode((string) ($parsedPath['path'] ?? '')), $allowedPaths, true)
    || isset($parsedPath['scheme'])
    || isset($parsedPath['host'])
    || isset($parsedPath['fragment'])) {
    session_write_close();
    respond(['error' => 'Đường dẫn này không nằm trong danh sách thử nghiệm local được phép.'], 400);
}
$allowedQuery = $query === [];
if (($parsedPath['path'] ?? '') === '/Website_Customer/pages/Login.php') {
    $allowedQuery = $query === []
        || (count($query) === 1 && ($query['mode'] ?? '') === 'register')
        || (count($query) === 1 && ($query['area'] ?? '') === 'staff');
} elseif (($parsedPath['path'] ?? '') === '/Website_Customer/pages/ThanhToan.php' && $method === 'GET') {
    $order = $query['order'] ?? null;
    $allowedQuery = count($query) === 1
        && is_string($order)
        && preg_match('/^[\w-]{1,64}$/', $order) === 1;
}
if (!$allowedQuery) {
    session_write_close();
    respond(['error' => 'Tham số URL này không được phép trong lượt thử nghiệm.'], 400);
}
if (!is_array($body['data'] ?? []) || !is_array($body['cookies'] ?? [])) {
    session_write_close();
    respond(['error' => 'Dữ liệu biểu mẫu hoặc cookie phiên thử nghiệm không hợp lệ.'], 400);
}
if (($run['requests'][$botId] ?? MAX_REQUESTS_PER_BOT) >= MAX_REQUESTS_PER_BOT) {
    session_write_close();
    respond(['error' => 'Bot thử nghiệm đã đạt giới hạn request cho phép.'], 429);
}

$_SESSION['load_test_run']['requests'][$botId]++;
$_SESSION['load_test_run']['expiresAt'] = time() + 1800;
if (!refreshDatabaseRunLease($database, $run['token'], $_SESSION['load_test_run']['expiresAt'])) {
    session_write_close();
    respond(['error' => 'Không thể gia hạn khóa lượt bot; request đã bị chặn.'], 409);
}
session_write_close();

$formData = $body['data'];
if ($kind === 'staff' && $method === 'POST'
    && ($parsedPath['path'] ?? '') === '/Website_Customer/pages/Login.php'
    && ($formData['action'] ?? '') === 'login') {
    $formData['area'] = 'staff';
    $formData['email'] = (string) getenv('LOAD_TEST_STAFF_EMAIL');
    $formData['password'] = (string) getenv('LOAD_TEST_STAFF_PASSWORD');
}

$cookies = [];
foreach ($body['cookies'] as $name => $value) {
    if (is_string($name) && preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name)
        && is_string($value) && !strpbrk($value, ";\r\n")) {
        $cookies[$name] = $value;
    }
}
$cookieHeader = [];
foreach ($cookies as $name => $value) {
    $cookieHeader[] = $name . '=' . $value;
}
$responseHeaders = [];
$setCookies = [];
$responseBody = '';
$bodyTooLarge = false;
$startedAt = microtime(true);
$targetUrl = rtrim($baseUrl, '/') . $path;
$curl = curl_init($targetUrl);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
    CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
    CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders, &$setCookies): int {
        $length = strlen($line);
        $separator = strpos($line, ':');
        if ($separator !== false) {
            $name = strtolower(trim(substr($line, 0, $separator)));
            $value = trim(substr($line, $separator + 1));
            if ($name === 'set-cookie') {
                $setCookies[] = $value;
            } else {
                $responseHeaders[$name] = $value;
            }
        }

        return $length;
    },
    CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$responseBody, &$bodyTooLarge): int {
        if (strlen($responseBody) + strlen($chunk) > 2 * 1024 * 1024) {
            $bodyTooLarge = true;
            return 0;
        }
        $responseBody .= $chunk;

        return strlen($chunk);
    },
]);
if ($cookieHeader) {
    curl_setopt($curl, CURLOPT_COOKIE, implode('; ', $cookieHeader));
}
if ($method === 'POST') {
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($formData, '', '&', PHP_QUERY_RFC1738));
}

$executed = curl_exec($curl);
$curlError = curl_error($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
curl_close($curl);

if ($executed === false) {
    respond([
        'status' => 0,
        'error' => $bodyTooLarge ? 'Phản hồi local vượt quá giới hạn 2 MB.' : $curlError,
        'ms' => (int) round((microtime(true) - $startedAt) * 1000),
        'cookies' => $cookies,
    ]);
}

foreach ($setCookies as $setCookie) {
    $parts = explode(';', $setCookie);
    $pair = explode('=', trim($parts[0]), 2);
    if (count($pair) !== 2 || !preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $pair[0])) {
        continue;
    }
    $expired = false;
    foreach (array_slice($parts, 1) as $attribute) {
        $attribute = trim($attribute);
        if (stripos($attribute, 'max-age=0') === 0
            || (stripos($attribute, 'expires=') === 0 && strtotime(substr($attribute, 8)) < time())) {
            $expired = true;
        }
    }
    if ($expired) {
        unset($cookies[$pair[0]]);
    } else {
        $cookies[$pair[0]] = $pair[1];
    }
}

respond([
    'status' => $status,
    'body' => $responseBody,
    'location' => (string) ($responseHeaders['location'] ?? ''),
    'ms' => (int) round((microtime(true) - $startedAt) * 1000),
    'cookies' => $cookies,
]);
