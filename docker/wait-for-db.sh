#!/bin/sh
set -eu

attempt=1
max_attempts=60

while [ "$attempt" -le "$max_attempts" ]; do
    if php -r '
        $host = getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("DB_PORT") ?: "3306";
        $database = getenv("DB_DATABASE") ?: "koracart";
        $username = getenv("DB_USERNAME") ?: "koracart";
        $password = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $exception) {
            exit(1);
        }
    '; then
        echo "MySQL is accepting connections."
        exit 0
    fi

    echo "Waiting for MySQL (attempt ${attempt}/${max_attempts})..."
    sleep 2
    attempt=$((attempt + 1))
done

echo "MySQL did not become ready within the allowed time."
exit 1
