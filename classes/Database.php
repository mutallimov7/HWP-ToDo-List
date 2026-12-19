<?php
// One PDO connection for the whole request + helpers for prepared statements
class Database
{
    private static ?PDO $connection = null;

    public static function get(): PDO
    {
        if (self::$connection === null) {
            try {
                self::$connection = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors become exceptions
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
                    ]
                );
                // same time zone as PHP (Baku), so NOW() and CURDATE() match date()
                self::$connection->exec("SET time_zone = '+04:00'");
            } catch (PDOException $e) {
                error_log('DB connection: ' . $e->getMessage());
                http_response_code(500);
                exit(IS_LOCAL ? 'Database connection failed: ' . $e->getMessage()
                              : 'The database is not available. Please try again later.');
            }
        }
        return self::$connection;
    }

    // prepare, bind each ? with its type, execute
    private static function run(string $sql, array $params): PDOStatement
    {
        $stmt = self::get()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($i + 1, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    // INSERT / UPDATE / DELETE: returns the number of affected rows
    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function lastInsertId(): int
    {
        return (int) self::get()->lastInsertId();
    }
}
