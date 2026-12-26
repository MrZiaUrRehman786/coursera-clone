#!/usr/bin/env bash
# ============================================================================
# docker-entrypoint.sh
# Configures dynamic cloud $PORT and auto-imports database.sql on first boot
# ============================================================================
set -e

# 1. Configure Apache to listen on the cloud platform's $PORT (default 8080)
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Auto-initialize MySQL schema & seed data if the 'users' table does not exist yet
php -r '
require "/var/www/html/config/config.php";
$dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
for ($attempt = 1; $attempt <= 10; $attempt++) {
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $exists = $pdo->query("SHOW TABLES LIKE \"users\"")->fetch();
        if (!$exists) {
            echo "[init] Importing database.sql into " . DB_NAME . "...\n";
            $sql = file_get_contents("/var/www/html/database.sql");
            // Strip CREATE DATABASE and USE statements so it runs inside the cloud DB
            $sql = preg_replace("/^CREATE DATABASE.*?;\s*/ims", "", $sql);
            $sql = preg_replace("/^USE\s+`?[^;`]+`?;\s*/ims", "", $sql);
            $pdo->exec($sql);
            echo "[init] Database schema and seed data imported successfully.\n";
        } else {
            echo "[init] Database already initialized.\n";
        }
        break;
    } catch (Throwable $e) {
        echo "[init] Waiting for MySQL (attempt {$attempt}/10): " . $e->getMessage() . "\n";
        sleep(2);
    }
}
'

# 3. Start Apache in the foreground
exec apache2-foreground
