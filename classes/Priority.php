<?php
class Priority
{
    private static ?array $cache = null;

    public function __construct(public int $id, public string $name)
    {
    }

    /** @return Priority[] indexed by id, from Very High (1) to Very Low (5) */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::fetchAll('SELECT idPriority, priority FROM priorities ORDER BY idPriority') as $row) {
                self::$cache[(int) $row['idPriority']] = new self((int) $row['idPriority'], $row['priority']);
            }
        }
        return self::$cache;
    }

    public static function exists(int $id): bool
    {
        return isset(self::all()[$id]);
    }

    // "Very High" -> "prio-very-high" (same classes as the front-end version)
    public static function cssClass(string $name): string
    {
        return 'prio-' . strtolower(str_replace(' ', '-', $name));
    }
}
