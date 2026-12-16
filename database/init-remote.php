<?php
// Run from CLI to initialize a remote MySQL database (e.g. Aiven):
// DATABASE_URL="mysql://user:pass@host:port/defaultdb" php database/init-remote.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$dbUrl = getenv('DATABASE_URL');
if (!$dbUrl) {
    fwrite(STDERR, "Set DATABASE_URL before running this script.\n");
    exit(1);
}
$parts = parse_url($dbUrl);
if ($parts === false || empty($parts['host'])) {
    fwrite(STDERR, "Invalid DATABASE_URL.\n");
    exit(1);
}

$host = $parts['host'];
$port = (string)($parts['port'] ?? '3306');
$database = ltrim($parts['path'] ?? '', '/') ?: 'defaultdb';
$user = rawurldecode($parts['user'] ?? '');
$pass = rawurldecode($parts['pass'] ?? '');

$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
$caPem = getenv('DB_SSL_CA_PEM');
if ($caPem !== false && trim($caPem) !== '') {
    $caPath = sys_get_temp_dir() . '/fixora-db-ca.pem';
    file_put_contents($caPath, str_replace('\n', "\n", trim($caPem)) . "\n");
    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
} else {
    $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

$db = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $user, $pass, $options);
$sql = file_get_contents(__DIR__ . '/schema-shared-host.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    $db->exec($stmt);
}
echo "Initialized tables in {$database} on {$host}:{$port}.\n";
