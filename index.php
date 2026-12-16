<?php
require 'logic.php';
session_name('FixoraLab');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$token = $_SESSION['token'] ??= bin2hex(random_bytes(24));
$id = $_SESSION['booking'] ?? 0;
$page = $_GET['p'] ?? 'home';
if (!in_array($page, ['home','book','track','details','pay','profile'], true)) $page = 'home';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
$r = null;
$payments = [];
$receipt = null;
$total = $paid = $due = 0;

function sql($statement, ...$params) {
    global $db;
    $query = $db->prepare($statement);
    $query->execute($params);
    return $query;
}
function go($page, $message, $booking) {
    session_regenerate_id(true);
    $_SESSION = ['notice' => $message, 'booking' => $booking];
    header("Location: ?p=$page", true, 303);
    exit;
}
try {
    $dbUrl = getenv('DATABASE_URL');
    $envHost = getenv('DB_HOST');
    $options = [
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ];
    if (($dbUrl !== false && $dbUrl !== '') || ($envHost !== false && $envHost !== '')) {
        if ($dbUrl !== false && $dbUrl !== '') {
            $parts = parse_url($dbUrl);
            if ($parts === false || empty($parts['host'])) throw new PDOException();
            $host = $parts['host'];
            $port = (string)($parts['port'] ?? '3306');
            $database = ltrim($parts['path'] ?? '', '/') ?: 'defaultdb';
            // Explicit Render credentials override an older password embedded in the URL.
            $envUser = getenv('DB_USER');
            $envPass = getenv('DB_PASS');
            $user = $envUser !== false && $envUser !== '' ? $envUser : rawurldecode($parts['user'] ?? '');
            $pass = $envPass !== false && $envPass !== '' ? $envPass : rawurldecode($parts['pass'] ?? '');
        } else {
            $host = $envHost;
            $port = getenv('DB_PORT') ?: '3306';
            $database = getenv('DB_NAME') ?: 'defaultdb';
            $user = getenv('DB_USER') ?: '';
            $pass = getenv('DB_PASS') ?: '';
        }
        $caPem = getenv('DB_SSL_CA_PEM');
        if ($caPem !== false && trim($caPem) !== '') {
            $normalizedPem = str_replace('\n', "\n", trim($caPem)) . "\n";
            $caPath = sys_get_temp_dir() . '/fixora-db-ca.pem';
            if (!is_file($caPath) || file_get_contents($caPath) !== $normalizedPem) {
                file_put_contents($caPath, $normalizedPem);
            }
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        } elseif (getenv('DB_SSL') !== '0') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        $db = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $user, $pass, $options);
        if (getenv('AUTO_INIT_DB') === '1' && !$db->query("SHOW TABLES LIKE 'bookings'")->fetchColumn()) {
            $schemaFile = is_file('/opt/fixora/schema-shared-host.sql') ? '/opt/fixora/schema-shared-host.sql' : __DIR__.'/database/schema-shared-host.sql';
            if (is_file($schemaFile)) {
                $sql = preg_replace('/^--.*$/m', '', file_get_contents($schemaFile));
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                    $db->exec($stmt);
                }
            }
        }
    } else {
        if (!is_file(__DIR__.'/config.php')) throw new PDOException();
        [$host, $database, $user, $pass] = require 'config.php';
        $db = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $user, $pass, $options);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            ensure(hash_equals($token, input('token')), 'Refresh the page and try again.');
            $action = input('action');
            if ($action === 'close') go('home', 'Booking closed. Keep your reference to reopen it.', 0);
            if ($action === 'track') {
                $reference = strtoupper(input('reference', 12));
                ensure(preg_match('/^FX[0-9]{3,10}$/D', $reference), 'Check the booking reference and mobile number.');
                $found = sql('SELECT b.id FROM bookings b JOIN customers c ON c.id=b.customer WHERE b.id=? AND c.mobile=?', substr($reference, 2), mobile())->fetchColumn();
                ensure($found && refNo($found) === $reference, 'Check the booking reference and mobile number.');
                go('details', 'Booking found.', $found);
            }
            $db->beginTransaction();
            if ($action === 'book') {
                $details = quoteVisit();
                sql('INSERT INTO customers(name,mobile,email,address) VALUES(?,?,?,?)', ...contact());
                $customer = $db->lastInsertId();
                sql('INSERT INTO bookings(customer,service,rate,units,visit,slot,note) VALUES(?,?,?,?,?,?,?)', $customer, ...$details);
                $new = $db->lastInsertId();
                $db->commit();
                go('details', 'Request saved. Keep '.refNo($new).' to track this booking.', $new);
            }
            // Lock the booking before checking the balance, so concurrent payments cannot overpay.
            $locked = sql('SELECT * FROM bookings WHERE id=? FOR UPDATE', $id)->fetch();
            ensure($locked, 'Find your booking before making changes.');
            $paidSoFar = paise(sql('SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking=?', $id)->fetchColumn());
            if ($action === 'profile') {
                sql('UPDATE customers SET name=?,mobile=?,email=?,address=? WHERE id=?', ...array_merge(contact(), [$locked['customer']]));
                $message = 'Contact updated. Track this booking with the updated mobile number.';
            } elseif ($action === 'pay') {
                $method = input('method');
                $amount = charge($locked, $method, $paidSoFar);
                sql('INSERT INTO payments(booking,amount,method) VALUES(?,?,?)', $id, money($amount), $method);
                $fullyPaid = $paidSoFar + $amount === paise($locked['rate']) * (int)$locked['units'];
                sql('UPDATE bookings SET status=? WHERE id=?', $fullyPaid ? 'Confirmed' : 'Requested', $id);
                $message = $fullyPaid ? 'Simulated payment saved. Your booking is fully paid and confirmed.' : 'Simulated part payment saved. Pay the remaining balance to confirm your booking.';
            } elseif ($action === 'cancel') {
                ensure($locked['status'] === 'Requested' && $paidSoFar === 0, 'Only unpaid requests can be cancelled. Paid bookings are retained; refunds are not part of this demo.');
                sql("UPDATE bookings SET status='Cancelled' WHERE id=?", $id);
                $message = 'Request cancelled. No records were deleted.';
            } else {
                throw new DomainException('Unknown action.');
            }
            $db->commit();
            go('details', $message, $id);
        } catch (DomainException $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $e->getMessage();
        }
    }
    if ($id) {
        $r = sql('SELECT b.*,c.name,c.email,c.address,c.mobile FROM bookings b JOIN customers c ON c.id=b.customer WHERE b.id=?', $id)->fetch();
        if ($r) {
            $payments = sql('SELECT id,amount,method,paid_at FROM payments WHERE booking=? ORDER BY id DESC', $id)->fetchAll();
            $total = paise($r['rate']) * (int)$r['units'];
            foreach ($payments as $payment) $paid += paise($payment['amount']);
            $due = $r['status'] === 'Cancelled' ? 0 : max(0, $total - $paid);
            $receipt = $payments[0] ?? null;
            if (isset($_GET['receipt'])) {
                $receipt = null;
                foreach ($payments as $payment) {
                    if ((string)$payment['id'] === $_GET['receipt']) $receipt = $payment;
                }
                if (!$receipt) $error = 'That receipt does not belong to this booking.';
            }
        }
    }
    if (isset($_GET['summary'])) {
        header('Content-Type: application/json');
        echo json_encode($r ? ['status'=>$r['status'], 'paid'=>money($paid), 'due'=>money($due), 'payments'=>count($payments)] : null);
        exit;
    }
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    // Keep technical details in server logs only; never expose DB errors or credentials to visitors.
    error_log('[Fixora database] SQLSTATE ' . $e->getCode() . ': ' . $e->getMessage());
    http_response_code(503);
    $error = 'The database operation could not be completed. Please try again or check the database setup.';
    if (isset($_GET['summary'])) {
        header('Content-Type: application/json');
        echo json_encode(['error'=>$error]);
        exit;
    }
}
if (in_array($page, ['details','profile','pay'], true) && !$r) $page = 'track';
$canPay = $r && $r['status'] !== 'Cancelled' && $due > 0;
$canCancel = $r && $r['status'] === 'Requested' && $paid === 0;
if ($page === 'pay' && $r && !$canPay) $page = 'details';
function startForm($action) {
    global $token;
    echo "<form method='post'><input type='hidden' name='token' value='$token'><input type='hidden' name='action' value='$action'>";
}
function contacts($row = []) {
    foreach (['name'=>'Full name','mobile'=>'Mobile number','email'=>'Email address','address'=>'Service address'] as $key=>$label) {
        $attrs = match($key) {
            'mobile'=>'type=tel maxlength=10 pattern="[6-9][0-9]{9}"',
            'email'=>'type=email maxlength=150',
            'address'=>'maxlength=300',
            default=>'maxlength=80'
        };
        echo "<label>$label<input required name='$key' $attrs value='".h(old($key, $row[$key] ?? ''))."'></label>";
    }
}
require 'view.php';
