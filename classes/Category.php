<?php
class Category
{
    public function __construct(
        public int $id,
        public string $name,
        public string $color = '#4a6fa5',
        public int $taskCount = 0
    ) {
    }

    private static function fromRow(array $row): self
    {
        return new self((int) $row['idCategory'], $row['category'], $row['color'], (int) ($row['taskCount'] ?? 0));
    }

    /** @return Category[] indexed by id, with the number of tasks of each category */
    public static function all(): array
    {
        $sql = 'SELECT c.idCategory, c.category, c.color, COUNT(t.idTask) AS taskCount
                FROM categories c
                LEFT JOIN tasks t ON t.idCategory = c.idCategory
                GROUP BY c.idCategory, c.category, c.color
                ORDER BY c.category';
        $list = [];
        foreach (Database::fetchAll($sql) as $row) {
            $list[(int) $row['idCategory']] = self::fromRow($row);
        }
        return $list;
    }

    public static function find(int $id): ?self
    {
        $row = Database::fetchOne('SELECT idCategory, category, color FROM categories WHERE idCategory = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /** @return string[] error messages */
    public static function validate(string $name, string $color, ?int $ignoreId = null): array
    {
        $errors = [];
        if ($name === '') {
            $errors[] = 'The category name is required.';
        } elseif (text_length($name) > 50) {
            $errors[] = 'The category name must be 50 characters or less.';
        } else {
            $row = Database::fetchOne('SELECT idCategory FROM categories WHERE category = ?', [$name]);
            if ($row && (int) $row['idCategory'] !== $ignoreId) {
                $errors[] = 'This category already exists.';
            }
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $errors[] = 'The color must look like #4a6fa5.';
        }
        return $errors;
    }

    public static function create(string $name, string $color): void
    {
        Database::execute('INSERT INTO categories (category, color) VALUES (?, ?)', [$name, strtolower($color)]);
    }

    public static function update(int $id, string $name, string $color): void
    {
        Database::execute('UPDATE categories SET category = ?, color = ? WHERE idCategory = ?', [$name, strtolower($color), $id]);
    }

    // a category that still has tasks cannot be deleted (data consistency)
    public static function delete(int $id): bool
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS n FROM tasks WHERE idCategory = ?', [$id]);
        if ((int) $row['n'] > 0) {
            return false;
        }
        return Database::execute('DELETE FROM categories WHERE idCategory = ?', [$id]) > 0;
    }
}
