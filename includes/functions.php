<?php
// UTF-8 text helpers: use mbstring when it is installed, otherwise PCRE (always available)
function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : (int) preg_match_all('/./us', $text);
}

function text_cut(string $text, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    preg_match('/^.{0,' . $max . '}/us', $text, $match);
    return $match[0] ?? '';
}

function text_lower(string $text): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

// a GET/POST value as a string: '' for missing values and for arrays like ?q[]=x
function str_param(mixed $value): string
{
    return is_string($value) ? $value : '';
}

// escape everything that is printed in the HTML (protection against XSS)
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// only go back to a page of this application (no open redirect)
function safe_return(mixed $url, string $default = 'index.php'): string
{
    return (is_string($url) && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?\z/', $url)) ? $url : $default;
}

// messages kept in the session until the next page (Post/Redirect/Get)
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// CSRF token: every POST form sends it back, so another site cannot post for the user
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', str_param($_POST['csrf'] ?? null))) {
        http_response_code(400);
        exit('Invalid form token. Go back, reload the page and try again.');
    }
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('This page only accepts POST requests.');
    }
    check_csrf();
}

// "2026-12-01" -> "2026-12-01" if valid, otherwise null
function valid_date(mixed $value): ?string
{
    if (!is_string($value) || $value === '') {
        return null;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return ($date && $date->format('Y-m-d') === $value) ? $value : null;
}

function positive_int(mixed $value): ?int
{
    $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $int === false ? null : $int;
}

function format_date(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '—';
}

function format_datetime(?string $date): string
{
    return $date ? date('d/m/Y H:i', strtotime($date)) : '—';
}

// read and clean the filters of the task list (from $_GET)
function read_task_filters(array $src): array
{
    $archived = str_param($src['archived'] ?? '0');
    return [
        'q'        => text_cut(trim(str_param($src['q'] ?? null)), 100),
        'category' => positive_int($src['category'] ?? null),
        'priority' => positive_int($src['priority'] ?? null),
        'status'   => positive_int($src['status'] ?? null),
        'tag'      => positive_int($src['tag'] ?? null),
        'due_from' => valid_date($src['due_from'] ?? null),
        'due_to'   => valid_date($src['due_to'] ?? null),
        'archived' => in_array($archived, ['0', '1', 'all'], true) ? $archived : '0',
        'overdue'  => !empty($src['overdue']),
    ];
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

// small HTML parts used on several pages
function status_badge(Task $task): string
{
    return '<span class="badge ' . Status::cssClass($task->statusId) . '">' . h($task->statusName) . '</span>';
}

function priority_badge(Task $task): string
{
    return '<span class="badge ' . Priority::cssClass($task->priorityName) . '">' . h($task->priorityName) . '</span>';
}

function category_label(Task $task): string
{
    return '<span class="category"><span class="dot" style="background:' . h($task->categoryColor) . '" aria-hidden="true"></span>'
         . h($task->categoryName) . '</span>';
}

function progress_bar(int $value): string
{
    return '<div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $value
         . '" aria-label="Progress"><span style="width:' . $value . '%"></span></div><small class="progress-value">' . $value . '%</small>';
}

function tag_list(Task $task): string
{
    if (!$task->tags) {
        return '';
    }
    $html = '<ul class="tags" aria-label="Tags">';
    foreach ($task->tags as $tag) {
        $html .= '<li>#' . h($tag) . '</li>';
    }
    return $html . '</ul>';
}

// form to change the status of a task directly from a table
function status_form(Task $task, string $return): string
{
    $id   = 'status-' . $task->id;
    $html = '<form method="post" action="task_action.php" class="status-form">' . csrf_field()
          . '<input type="hidden" name="action" value="status">'
          . '<input type="hidden" name="id" value="' . $task->id . '">'
          . '<input type="hidden" name="return" value="' . h($return) . '">'
          . '<label class="visually-hidden" for="' . $id . '">Status of ' . h($task->title) . '</label>'
          . '<select id="' . $id . '" name="status" class="status-select ' . Status::cssClass($task->statusId) . ' js-autosubmit">';
    foreach (Status::all() as $status) {
        $html .= '<option value="' . $status->id . '"' . selected($status->id, $task->statusId) . '>' . h($status->name) . '</option>';
    }
    return $html . '</select> <button type="submit" class="btn btn-small js-hidden">Save</button></form>';
}
