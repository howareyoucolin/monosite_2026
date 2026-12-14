<?php

declare(strict_types=1);

$remote = getenv('MIGRATE_REMOTE') === '1';
$prefix = $remote ? 'REMOTE_DB_' : 'DB_';

$required = static function (string $field) use ($prefix): string {
    $name = $prefix . $field;
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException("Missing database setting $name.");
    }
    return $value;
};

try {
    $host = $required('HOST');
    $database = $required('DATABASE');
    $username = $required('USERNAME');
    $password = $required('PASSWORD');
    $portValue = getenv($prefix . 'PORT');
    $port = filter_var($portValue === false || $portValue === '' ? '3306' : $portValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if ($port === false || str_contains($host, ';') || str_contains($database, ';')) {
        throw new RuntimeException('Invalid database host, database name, or port.');
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    $tls = $remote ? getenv('REMOTE_DB_TLS') : '0';
    if ($tls === false) {
        $tls = '1';
    }
    if (!in_array($tls, ['0', '1'], true)) {
        throw new RuntimeException('Set REMOTE_DB_TLS to 0 or 1.');
    }
    if ($tls === '1') {
        $customCa = '/run/remote-db-ca.pem';
        $options[PDO::MYSQL_ATTR_SSL_CA] = is_file($customCa)
            ? $customCa
            : '/etc/ssl/certs/ca-certificates.crt';
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    $db = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        $options
    );
    if ($tls === '1') {
        $status = $db->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch(PDO::FETCH_NUM);
        if (empty($status[1])) {
            throw new RuntimeException('The database connection did not negotiate TLS.');
        }
    }

    $lock = $db->prepare('SELECT GET_LOCK(?, 15)');
    $lock->execute([hash('sha256', 'booking:migrations:' . $database)]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Could not acquire the database migration lock.');
    }
    $lock->closeCursor();

    $db->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            migration VARCHAR(255) NOT NULL PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
    $applied = array_fill_keys($db->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN), true);
    $record = $db->prepare('INSERT INTO migrations (migration) VALUES (?)');
    $files = glob(__DIR__ . '/migrations/*.php');
    if ($files === false) {
        throw new RuntimeException('Could not list migration files.');
    }

    $count = 0;
    foreach ($files as $file) {
        $name = basename($file, '.php');
        if (isset($applied[$name])) {
            continue;
        }
        if (!preg_match('/\A\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+\z/', $name)) {
            throw new RuntimeException("Invalid migration filename: $name.php");
        }

        echo "Applying $name\n";
        $up = require $file;
        if (!is_callable($up)) {
            throw new RuntimeException("$name.php must return a callable.");
        }
        $up($db);
        $record->execute([$name]);
        $count++;
    }

    echo $count === 0 ? "No pending migrations.\n" : "Applied $count migration(s).\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Migration failed: {$error->getMessage()}\n");
    exit(1);
}
