<?php
/**
 * LIBRARIUM — Global Helper Functions
 * includes/helpers.php
 *
 * Reusable utilities used across all modules.
 */

declare(strict_types=1);

// ── JSON Response ─────────────────────────────────────────
/**
 * Send a JSON response and exit.
 * All PHP API endpoints return this structure so the
 * frontend can use a single response handler.
 *
 * Frontend expects: { success: bool, data?: any, message?: string, errors?: [] }
 */
function jsonResponse(bool $success, mixed $data = null, string $message = '', int $httpCode = 200): never
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $payload = ['success' => $success];
    if ($data    !== null) $payload['data']    = $data;
    if ($message !== '')   $payload['message'] = $message;

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonSuccess(mixed $data = null, string $message = '', int $code = 200): never
{
    jsonResponse(true, $data, $message, $code);
}

function jsonError(string $message, int $code = 400, mixed $data = null): never
{
    jsonResponse(false, $data, $message, $code);
}

// ── Input Sanitisation ────────────────────────────────────
/**
 * Get and trim a POST field. Returns '' if missing.
 */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/**
 * Get and trim a GET field. Returns '' if missing.
 */
function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

/**
 * Decode JSON body (for fetch API with application/json Content-Type).
 * Returns array or throws on malformed JSON.
 */
function jsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonError('Invalid JSON body.', 400);
    }
    return $decoded ?? [];
}

/**
 * Require a specific HTTP method; send 405 otherwise.
 */
function requireMethod(string ...$methods): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        jsonError('Method not allowed.', 405);
    }
}

// ── Validation ────────────────────────────────────────────
/**
 * Validate an array of fields against simple rules.
 * Returns array of error strings (empty = valid).
 *
 * Rules: required | email | min:n | max:n | in:a,b,c | numeric | isbn
 */
function validate(array $data, array $rules): array
{
    $errors = [];

    foreach ($rules as $field => $ruleString) {
        $value  = $data[$field] ?? '';
        $parts  = explode('|', $ruleString);

        foreach ($parts as $rule) {
            [$ruleName, $ruleParam] = array_pad(explode(':', $rule, 2), 2, null);

            switch ($ruleName) {
                case 'required':
                    if ($value === '' || $value === null) {
                        $errors[] = ucfirst($field) . ' is required.';
                    }
                    break;
                case 'email':
                    if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = ucfirst($field) . ' must be a valid email.';
                    }
                    break;
                case 'min':
                    if (strlen((string) $value) < (int) $ruleParam) {
                        $errors[] = ucfirst($field) . " must be at least {$ruleParam} characters.";
                    }
                    break;
                case 'max':
                    if (strlen((string) $value) > (int) $ruleParam) {
                        $errors[] = ucfirst($field) . " must not exceed {$ruleParam} characters.";
                    }
                    break;
                case 'in':
                    $allowed = explode(',', $ruleParam ?? '');
                    if ($value !== '' && !in_array($value, $allowed, true)) {
                        $errors[] = ucfirst($field) . ' has an invalid value.';
                    }
                    break;
                case 'numeric':
                    if ($value !== '' && !is_numeric($value)) {
                        $errors[] = ucfirst($field) . ' must be a number.';
                    }
                    break;
                case 'min_val':
                    if ($value !== '' && (float) $value < (float) $ruleParam) {
                        $errors[] = ucfirst($field) . " must be at least {$ruleParam}.";
                    }
                    break;
                case 'year':
                    $y = (int) $value;
                    if ($value !== '' && ($y < 1000 || $y > (int) date('Y') + 1)) {
                        $errors[] = ucfirst($field) . ' must be a valid year.';
                    }
                    break;
            }
        }
    }

    return $errors;
}

// ── CORS (for local dev with separate frontend) ───────────
function setCorsHeaders(): void
{
    // Allow the Librarium frontend origin in dev
    $allowed = ['http://localhost', 'http://127.0.0.1', 'http://localhost:5500', 'http://127.0.0.1:5500'];
    $origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $allowed, true)) {
        header("Access-Control-Allow-Origin: {$origin}");
    }
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// ── Activity Logger ───────────────────────────────────────
/**
 * Insert an activity record so the dashboard feed stays current.
 * type: borrow | return | overdue | add | delete | user
 */
function logActivity(string $type, string $text, string $color = '#4f6ef7'): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_log (type, text, color) VALUES (?, ?, ?)'
        );
        $stmt->execute([$type, $text, $color]);
    } catch (Throwable) {
        // Activity logging must never crash the main operation
    }
}

// ── Borrow Status Calculator ──────────────────────────────
/**
 * Recalculate a borrow record's status based on today's date.
 * Mirrors the frontend Utils.daysUntil() logic exactly.
 */
function calcBorrowStatus(?string $dueDate, ?string $returnDate): string
{
    if ($returnDate !== null) return 'returned';
    if ($dueDate === null)    return 'active';

    $today = new DateTimeImmutable('today');
    $due   = new DateTimeImmutable($dueDate);
    $days  = (int) $today->diff($due)->days * ($due >= $today ? 1 : -1);

    if ($days < 0)  return 'overdue';
    if ($days <= 3) return 'due-soon';
    return 'active';
}

// ── Initials Generator ────────────────────────────────────
function makeInitials(string $name): string
{
    $words = preg_split('/\s+/', trim($name));
    $init  = '';
    foreach ($words as $w) {
        if ($w !== '') $init .= strtoupper($w[0]);
    }
    return substr($init, 0, 2);
}

// ── Random Avatar Color ───────────────────────────────────
function randomColor(): string
{
    $palette = ['#4f6ef7','#7c3aed','#16a34a','#d97706','#0284c7','#dc2626','#a78bfa'];
    return $palette[array_rand($palette)];
}
