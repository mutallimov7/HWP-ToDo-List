<?php
// Tags: the many-to-many side (a task has many tags, a tag is used by many tasks)
class Tag
{
    public const MAX_LENGTH   = 30;
    public const MAX_PER_TASK = 10;

    public function __construct(public int $id, public string $name, public int $taskCount = 0)
    {
    }

    /** @return Tag[] with the number of tasks using each tag */
    public static function all(): array
    {
        $sql = 'SELECT tg.idTag, tg.tag, COUNT(tt.idTask) AS taskCount
                FROM tags tg
                LEFT JOIN task_tags tt ON tt.idTag = tg.idTag
                GROUP BY tg.idTag, tg.tag
                ORDER BY tg.tag';
        return array_map(
            fn(array $row) => new self((int) $row['idTag'], $row['tag'], (int) $row['taskCount']),
            Database::fetchAll($sql)
        );
    }

    // "PHP, mysql ,  php" -> ["php", "mysql"]
    public static function parse(string $input): array
    {
        $names = [];
        foreach (explode(',', $input) as $part) {
            $name = text_lower(preg_replace('/\s+/', ' ', trim($part)));
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }
        return $names;
    }

    // replace the tags of a task (called inside the transaction of Task::save)
    public static function syncForTask(int $taskId, array $names): void
    {
        Database::execute('DELETE FROM task_tags WHERE idTask = ?', [$taskId]);
        foreach ($names as $name) {
            Database::execute('INSERT IGNORE INTO tags (tag) VALUES (?)', [$name]);
            $row = Database::fetchOne('SELECT idTag FROM tags WHERE tag = ?', [$name]);
            Database::execute('INSERT IGNORE INTO task_tags (idTask, idTag) VALUES (?, ?)', [$taskId, (int) $row['idTag']]);
        }
    }

    public static function delete(int $id): bool
    {
        // task_tags rows are removed by ON DELETE CASCADE
        return Database::execute('DELETE FROM tags WHERE idTag = ?', [$id]) > 0;
    }

    public static function deleteUnused(): int
    {
        return Database::execute('DELETE FROM tags WHERE idTag NOT IN (SELECT idTag FROM task_tags)');
    }
}
