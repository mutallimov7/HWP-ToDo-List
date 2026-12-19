<?php
// Numbers for the dashboard and the charts (SQL aggregate functions)
class Statistics
{
    // dashboard: active (not archived) tasks
    public static function overview(): array
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(idStatus = 1), 0) AS pending,
                    COALESCE(SUM(idStatus = 2), 0) AS inProgress,
                    COALESCE(SUM(idStatus = 3), 0) AS completed,
                    COALESCE(SUM(idStatus = 4), 0) AS cancelled,
                    COALESCE(SUM(idStatus IN (1, 2) AND dueDate < CURDATE()), 0) AS overdue,
                    COALESCE(SUM(idStatus IN (1, 2) AND dueDate BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY), 0) AS dueSoon,
                    COALESCE(ROUND(AVG(progress)), 0) AS avgProgress
             FROM tasks
             WHERE archived = 0'
        );
        $row = array_map('intval', $row);
        $row['completionRate'] = self::rate($row['completed'], $row['total'] - $row['cancelled']);
        return $row;
    }

    // completed / (all tasks - cancelled tasks), in %
    public static function rate(int $completed, int $total): int
    {
        return $total > 0 ? (int) round($completed * 100 / $total) : 0;
    }

    /*
     * Filters of the statistics page: from / to (creation date), category, status, priority.
     * Returns the SQL condition (on the alias t) and its parameters.
     */
    private static function conditions(array $f, string $dateColumn = 't.createdAt'): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if (!empty($f['from'])) {
            $where[]  = "DATE($dateColumn) >= ?";
            $params[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $where[]  = "DATE($dateColumn) <= ?";
            $params[] = $f['to'];
        }
        foreach (['category' => 't.idCategory', 'status' => 't.idStatus', 'priority' => 't.idPriority'] as $key => $column) {
            if (!empty($f[$key])) {
                $where[]  = "$column = ?";
                $params[] = (int) $f[$key];
            }
        }
        return [implode(' AND ', $where), $params];
    }

    public static function summary(array $f): array
    {
        [$cond, $params] = self::conditions($f);
        $row = Database::fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(t.idStatus = 3), 0) AS completed,
                    COALESCE(SUM(t.idStatus = 4), 0) AS cancelled,
                    COALESCE(ROUND(AVG(t.progress)), 0) AS avgProgress,
                    COALESCE(SUM(t.idStatus IN (1, 2) AND t.dueDate < CURDATE()), 0) AS overdue
             FROM tasks t
             WHERE $cond",
            $params
        );
        $row = array_map('intval', $row);
        $row['completionRate'] = self::rate($row['completed'], $row['total'] - $row['cancelled']);
        return $row;
    }

    // LEFT JOIN from the lookup table, so values with 0 tasks are also shown
    public static function byStatus(array $f): array
    {
        [$cond, $params] = self::conditions($f);
        return Database::fetchAll(
            "SELECT s.idStatus AS id, s.status AS label, COUNT(t.idTask) AS total
             FROM statuses s
             LEFT JOIN tasks t ON t.idStatus = s.idStatus AND $cond
             GROUP BY s.idStatus, s.status
             ORDER BY s.idStatus",
            $params
        );
    }

    public static function byPriority(array $f): array
    {
        [$cond, $params] = self::conditions($f);
        return Database::fetchAll(
            "SELECT p.idPriority AS id, p.priority AS label, COUNT(t.idTask) AS total
             FROM priorities p
             LEFT JOIN tasks t ON t.idPriority = p.idPriority AND $cond
             GROUP BY p.idPriority, p.priority
             ORDER BY p.idPriority",
            $params
        );
    }

    public static function byCategory(array $f): array
    {
        [$cond, $params] = self::conditions($f);
        return Database::fetchAll(
            "SELECT c.idCategory AS id, c.category AS label, c.color,
                    COUNT(t.idTask) AS total,
                    COALESCE(SUM(t.idStatus = 3), 0) AS completed,
                    COALESCE(SUM(t.idStatus = 4), 0) AS cancelled
             FROM categories c
             LEFT JOIN tasks t ON t.idCategory = c.idCategory AND $cond
             GROUP BY c.idCategory, c.category, c.color
             ORDER BY c.category",
            $params
        );
    }

    /*
     * Monthly productivity: tasks created and tasks completed per month.
     * Created tasks are counted on createdAt, completed tasks on completedAt.
     */
    public static function monthly(array $f, array $months): array
    {
        $result = [];
        foreach ($months as $month) {
            $result[$month] = ['created' => 0, 'completed' => 0];
        }
        // the dates chosen by the user, otherwise the whole months shown on the chart
        $range = [
            'from' => $f['from'] ?? $months[0] . '-01',
            'to'   => $f['to'] ?? date('Y-m-t', strtotime(end($months) . '-01')),
        ];

        [$cond, $params] = self::conditions(array_merge($f, $range));
        $rows = Database::fetchAll(
            "SELECT DATE_FORMAT(t.createdAt, '%Y-%m') AS ym, COUNT(*) AS n
             FROM tasks t WHERE $cond GROUP BY ym",
            $params
        );
        foreach ($rows as $row) {
            if (isset($result[$row['ym']])) {
                $result[$row['ym']]['created'] = (int) $row['n'];
            }
        }

        [$cond, $params] = self::conditions(array_merge($f, $range), 't.completedAt');
        $rows = Database::fetchAll(
            "SELECT DATE_FORMAT(t.completedAt, '%Y-%m') AS ym, COUNT(*) AS n
             FROM tasks t WHERE t.completedAt IS NOT NULL AND $cond GROUP BY ym",
            $params
        );
        foreach ($rows as $row) {
            if (isset($result[$row['ym']])) {
                $result[$row['ym']]['completed'] = (int) $row['n'];
            }
        }
        return $result;
    }

    // list of months between two dates ("2026-07", "2026-08", ...), at most 24
    public static function monthRange(?string $from, ?string $to): array
    {
        $end   = new DateTime(($to ?? date('Y-m-d')));
        $start = $from ? new DateTime($from) : (clone $end)->modify('-5 months');
        $start->modify('first day of this month');
        $end->modify('first day of this month');
        $months = [];
        while ($start <= $end && count($months) < 24) {
            $months[] = $start->format('Y-m');
            $start->modify('+1 month');
        }
        return $months ?: [date('Y-m')];
    }
}
