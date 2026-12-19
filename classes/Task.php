<?php
class Task
{
    // columns allowed in ORDER BY (never put user input directly in SQL)
    // default order: open tasks first (by due date), then completed / cancelled ones
    public const DEFAULT_SORT = 'smart';

    public const SORTABLE = [
        'title'    => 't.taskTitle',
        'category' => 'c.category',
        'priority' => 't.idPriority',
        'status'   => 't.idStatus',
        'due'      => 't.dueDate',
        'progress' => 't.progress',
        'created'  => 't.createdAt',
    ];

    public const TITLE_MAX       = 100;
    public const DESCRIPTION_MAX = 500;

    public ?int $id = null;
    public string $title = '';
    public string $description = '';
    public int $categoryId = 0;
    public int $priorityId = 3;
    public int $statusId = Status::PENDING;
    public ?string $dueDate = null;
    public int $progress = 0;
    public bool $archived = false;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;
    public ?string $completedAt = null;
    /** @var string[] */
    public array $tags = [];

    // values read from the joined tables
    public string $categoryName = '';
    public string $categoryColor = '#4a6fa5';
    public string $priorityName = '';
    public string $statusName = '';

    // one task with its category, priority, status and tags (tags with a subquery)
    private const SELECT = "SELECT t.*, c.category, c.color, p.priority, s.status,
               (SELECT GROUP_CONCAT(tg.tag ORDER BY tg.tag SEPARATOR ',')
                FROM task_tags tt
                JOIN tags tg ON tg.idTag = tt.idTag
                WHERE tt.idTask = t.idTask) AS tagList
        FROM tasks t
        JOIN categories c ON c.idCategory = t.idCategory
        JOIN priorities p ON p.idPriority = t.idPriority
        JOIN statuses s   ON s.idStatus   = t.idStatus";

    public static function fromRow(array $row): self
    {
        $task = new self();
        $task->id            = (int) $row['idTask'];
        $task->title         = $row['taskTitle'];
        $task->description   = $row['taskDescription'] ?? '';
        $task->categoryId    = (int) $row['idCategory'];
        $task->priorityId    = (int) $row['idPriority'];
        $task->statusId      = (int) $row['idStatus'];
        $task->dueDate       = $row['dueDate'];
        $task->progress      = (int) $row['progress'];
        $task->archived      = (bool) $row['archived'];
        $task->createdAt     = $row['createdAt'];
        $task->updatedAt     = $row['updatedAt'];
        $task->completedAt   = $row['completedAt'];
        $task->tags          = $row['tagList'] ? explode(',', $row['tagList']) : [];
        $task->categoryName  = $row['category'];
        $task->categoryColor = $row['color'];
        $task->priorityName  = $row['priority'];
        $task->statusName    = $row['status'];
        return $task;
    }

    public static function find(int $id): ?self
    {
        $row = Database::fetchOne(self::SELECT . ' WHERE t.idTask = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Tasks matching the filters. Every value goes through a ? placeholder.
     * Filters: q, category, priority, status, tag, due_from, due_to,
     *          archived ('0' active, '1' archived, 'all'), overdue, upcoming (days), exclude_status
     * @return Task[]
     */
    public static function search(array $filters = [], string $sort = 'due', string $dir = 'asc', ?int $limit = null): array
    {
        $where  = [];
        $params = [];

        $archived = $filters['archived'] ?? '0';
        if ($archived !== 'all') {
            $where[]  = 't.archived = ?';
            $params[] = $archived === '1' ? 1 : 0;
        }

        if (($filters['q'] ?? '') !== '') {
            // % and _ typed by the user are searched as normal characters
            $like     = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[]  = '(t.taskTitle LIKE ? OR t.taskDescription LIKE ?)';
            array_push($params, $like, $like);
        }

        foreach (['category' => 't.idCategory', 'priority' => 't.idPriority', 'status' => 't.idStatus'] as $key => $column) {
            if (!empty($filters[$key])) {
                $where[]  = "$column = ?";
                $params[] = (int) $filters[$key];
            }
        }

        if (!empty($filters['exclude_status'])) {
            $where[]  = 't.idStatus <> ?';
            $params[] = (int) $filters['exclude_status'];
        }

        if (!empty($filters['tag'])) {
            $where[]  = 'EXISTS (SELECT 1 FROM task_tags tt2 WHERE tt2.idTask = t.idTask AND tt2.idTag = ?)';
            $params[] = (int) $filters['tag'];
        }

        if (!empty($filters['due_from'])) {
            $where[]  = 't.dueDate >= ?';
            $params[] = $filters['due_from'];
        }
        if (!empty($filters['due_to'])) {
            $where[]  = 't.dueDate <= ?';
            $params[] = $filters['due_to'];
        }

        if (!empty($filters['overdue'])) {
            $where[] = 't.idStatus IN (' . implode(', ', Status::OPEN) . ') AND t.dueDate < CURDATE()';
        }
        if (!empty($filters['upcoming'])) {
            $where[]  = 't.idStatus IN (' . implode(', ', Status::OPEN) . ') AND t.dueDate BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY';
            $params[] = (int) $filters['upcoming'];
        }

        if (isset(self::SORTABLE[$sort])) {
            $column    = self::SORTABLE[$sort];
            $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
            $order     = "$column IS NULL, $column $direction, t.idTask";
        } else {
            $order = 't.idStatus IN (' . Status::COMPLETED . ', ' . Status::CANCELLED . '), t.dueDate IS NULL, t.dueDate, t.idTask';
        }

        $sql = self::SELECT
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY ' . $order;

        if ($limit !== null) {
            $sql     .= ' LIMIT ?';
            $params[] = $limit;
        }

        return array_map([self::class, 'fromRow'], Database::fetchAll($sql, $params));
    }

    // fill the task with the values of the form
    public function fillFromForm(array $post): void
    {
        $this->title       = trim(str_param($post['title'] ?? null));
        $this->description = trim(str_param($post['description'] ?? null));
        $this->categoryId  = (int) ($post['category'] ?? 0);
        $this->priorityId  = (int) ($post['priority'] ?? 0);
        $this->statusId    = (int) ($post['status'] ?? 0);
        $due               = trim(str_param($post['due_date'] ?? null));
        $this->dueDate     = $due === '' ? null : $due;
        $this->progress    = (int) ($post['progress'] ?? 0);
        $this->tags        = Tag::parse(str_param($post['tags'] ?? null));
    }

    /** @return array<string,string> field => error message */
    public function validate(): array
    {
        $errors = [];

        if ($this->title === '') {
            $errors['title'] = 'The title is required.';
        } elseif (text_length($this->title) > self::TITLE_MAX) {
            $errors['title'] = 'The title must be ' . self::TITLE_MAX . ' characters or less.';
        }
        if (text_length($this->description) > self::DESCRIPTION_MAX) {
            $errors['description'] = 'The description must be ' . self::DESCRIPTION_MAX . ' characters or less.';
        }
        if (Category::find($this->categoryId) === null) {
            $errors['category'] = 'Choose a category.';
        }
        if (!Priority::exists($this->priorityId)) {
            $errors['priority'] = 'Choose a priority.';
        }
        if (!Status::exists($this->statusId)) {
            $errors['status'] = 'Choose a status.';
        }
        if ($this->dueDate !== null && valid_date($this->dueDate) === null) {
            $errors['due_date'] = 'Enter a valid date.';
        }
        if ($this->progress < 0 || $this->progress > 100) {
            $errors['progress'] = 'The progress must be between 0 and 100.';
        }
        if (count($this->tags) > Tag::MAX_PER_TASK) {
            $errors['tags'] = 'Use ' . Tag::MAX_PER_TASK . ' tags at most.';
        } else {
            foreach ($this->tags as $tag) {
                if (text_length($tag) > Tag::MAX_LENGTH) {
                    $errors['tags'] = 'Each tag must be ' . Tag::MAX_LENGTH . ' characters or less.';
                    break;
                }
            }
        }
        return $errors;
    }

    /*
     * Business rules (the same for the form and for the dashboard):
     *  - Pending      -> progress 0 %
     *  - In Progress  -> progress kept, but at most 99 % (100 % means completed)
     *  - Completed    -> progress 100 % and the completion date is saved
     *  - Cancelled    -> progress kept (at most 99 %), never late, not counted in the completion rate
     */
    public function applyRules(): void
    {
        switch ($this->statusId) {
            case Status::PENDING:
                $this->progress    = 0;
                $this->completedAt = null;
                break;
            case Status::IN_PROGRESS:
            case Status::CANCELLED:
                $this->progress    = min($this->progress, 99);
                $this->completedAt = null;
                break;
            case Status::COMPLETED:
                $this->progress      = 100;
                $this->completedAt ??= date('Y-m-d H:i:s');
                break;
        }
    }

    // INSERT or UPDATE, with the tags, in one transaction
    public function save(bool $withTags = true): void
    {
        $this->applyRules();
        $db = Database::get();
        $db->beginTransaction();
        try {
            if ($this->id === null) {
                Database::execute(
                    'INSERT INTO tasks (taskTitle, taskDescription, idCategory, idPriority, idStatus, dueDate, progress, completedAt)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->title, $this->description, $this->categoryId, $this->priorityId,
                     $this->statusId, $this->dueDate, $this->progress, $this->completedAt]
                );
                $this->id = Database::lastInsertId();
            } else {
                Database::execute(
                    'UPDATE tasks
                     SET taskTitle = ?, taskDescription = ?, idCategory = ?, idPriority = ?, idStatus = ?,
                         dueDate = ?, progress = ?, completedAt = ?
                     WHERE idTask = ?',
                    [$this->title, $this->description, $this->categoryId, $this->priorityId,
                     $this->statusId, $this->dueDate, $this->progress, $this->completedAt, $this->id]
                );
            }
            if ($withTags) {
                Tag::syncForTask($this->id, $this->tags);
            }
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // status update from the dashboard / task list
    public static function changeStatus(int $id, int $statusId): bool
    {
        $task = self::find($id);
        if ($task === null || !Status::exists($statusId)) {
            return false;
        }
        $task->statusId = $statusId;
        $task->save(false);
        return true;
    }

    public static function toggleArchive(int $id): bool
    {
        return Database::execute('UPDATE tasks SET archived = 1 - archived WHERE idTask = ?', [$id]) > 0;
    }

    public static function delete(int $id): bool
    {
        // the rows of task_tags are deleted by ON DELETE CASCADE
        return Database::execute('DELETE FROM tasks WHERE idTask = ?', [$id]) > 0;
    }

    public function isOverdue(): bool
    {
        return $this->dueDate !== null
            && in_array($this->statusId, Status::OPEN, true)
            && $this->dueDate < date('Y-m-d');
    }

    // "in 3 days", "today", "2 days late"
    public function dueLabel(): string
    {
        if ($this->dueDate === null) {
            return 'No due date';
        }
        $days = (int) (new DateTime(date('Y-m-d')))->diff(new DateTime($this->dueDate))->format('%r%a');
        if (!in_array($this->statusId, Status::OPEN, true)) {
            return format_date($this->dueDate);
        }
        return match (true) {
            $days === 0  => 'Today',
            $days === 1  => 'Tomorrow',
            $days > 1    => "In $days days",
            $days === -1 => '1 day late',
            default      => abs($days) . ' days late',
        };
    }
}
