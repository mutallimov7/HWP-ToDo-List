<?php
class Status
{
    public const PENDING     = 1;
    public const IN_PROGRESS = 2;
    public const COMPLETED   = 3;
    public const CANCELLED   = 4;

    // statuses of a task that is still open (can be late)
    public const OPEN = [self::PENDING, self::IN_PROGRESS];

    private static ?array $cache = null;

    public function __construct(public int $id, public string $name)
    {
    }

    /** @return Status[] indexed by id */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::fetchAll('SELECT idStatus, status FROM statuses ORDER BY idStatus') as $row) {
                self::$cache[(int) $row['idStatus']] = new self((int) $row['idStatus'], $row['status']);
            }
        }
        return self::$cache;
    }

    public static function exists(int $id): bool
    {
        return isset(self::all()[$id]);
    }

    public static function cssClass(int $id): string
    {
        return match ($id) {
            self::PENDING     => 'status-pending',
            self::IN_PROGRESS => 'status-progress',
            self::COMPLETED   => 'status-completed',
            self::CANCELLED   => 'status-cancelled',
            default           => '',
        };
    }
}
