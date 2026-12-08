<?php
/**
 * HireMind — includes/helpers.php
 * Purpose : Small helpers used by every page: escaping, URLs, redirects, flash messages,
 *           form input, formatting and turning database errors into friendly messages.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

/** Escape for HTML output. Use on EVERY value that is echoed. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** App URL for a path relative to app/, e.g. url('client/project.php?id=3'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Link to a page that may be built in a later phase: '#' until the file exists. */
function page_url(string $path): string
{
    $file = APP_ROOT . '/' . strtok(ltrim($path, '/'), '?');
    return is_file($file) ? url($path) : '#';
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Used when an ID in the URL does not exist OR belongs to someone else. Both get the same
 * message, so a user cannot discover which IDs exist by trying them.
 */
function not_found(string $backPath): never
{
    flash('error', 'That item was not found, or you do not have access to it.');
    redirect($backPath);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed string from POST (or '' if missing / not a string). */
function post_str(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Integer from POST, or null when empty / not a whole number. */
function post_int(string $key): ?int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false ? null : $value;
}

/** Decimal from POST as a string with 2 decimals, or null when not a number. */
function post_money(string $key): ?string
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_FLOAT);
    return $value === false ? null : number_format((float) $value, 2, '.', '');
}

function get_str(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function get_int(string $key): ?int
{
    $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false ? null : $value;
}

// ---------------------------------------------------------------- flash messages (Post/Redirect/Get)

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears all flash messages. */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Keep submitted values (never passwords) so a form can be refilled after a redirect. */
function remember_input(array $input): void
{
    unset($input['password'], $input['password_confirm'], $input['csrf_token']);
    $_SESSION['old'] = $input;
}

/** Previously submitted value for a field (one request only), else the default. */
function old(string $key, mixed $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return (string) ($old[$key] ?? $default);
}

// ---------------------------------------------------------------- formatting

function money(mixed $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

/** Whole dollars for big numbers on cards, e.g. $11,840. */
function money0(mixed $amount): string
{
    return '$' . number_format((float) $amount, 0);
}

function date_fmt(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '—';
}

function label(string $value): string
{
    return ucfirst(strtolower(str_replace('_', ' ', $value)));
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = $parts[0][0] ?? '';
    $last  = count($parts) > 1 ? $parts[count($parts) - 1][0] : '';
    return strtoupper($first . $last);
}

// ---------------------------------------------------------------- database errors → friendly text

/** True when the error is a duplicate key (MySQL/MariaDB error 1062). */
function is_duplicate_key(PDOException $e): bool
{
    return (int) ($e->errorInfo[1] ?? 0) === 1062;
}

/**
 * Turns a PDOException into a message that is safe and useful to show.
 * - SQLSTATE 45000: our own SIGNAL from a trigger/procedure → show its text unchanged.
 * - Duplicates / CHECK / FOREIGN KEY: map the constraint name to a sentence.
 * - Anything else: log it and show a generic message.
 */
function db_error_message(PDOException $e): string
{
    $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
    $driverMsg = (string) ($e->errorInfo[2] ?? $e->getMessage());

    if ($sqlState === '45000') {
        return $driverMsg;
    }

    $friendly = [
        'uq_users_email'                  => 'An account with this email address already exists.',
        'uq_proposals_project_freelancer' => 'You have already sent a proposal for this project.',
        'uq_reviews_assignment_role'      => 'You have already reviewed this assignment.',
        'uq_ai_categories_name'           => 'A category with this name already exists.',
        'uq_skills_name'                  => 'A skill with this name already exists.',
        'uq_ai_services_name'             => 'A service with this name already exists.',
        // Composite primary keys are always reported as 'PRIMARY'; pages that can hit one
        // check is_duplicate_key() first and give a more specific message.
        'PRIMARY'                         => 'This item already exists.',
        'chk_users_email'                 => 'Please enter a valid email address.',
        'chk_clients_org_name'            => 'Please enter your organisation name.',
        'chk_freelancers_rate'            => 'The hourly rate cannot be negative.',
        'chk_freelancers_experience'      => 'Years of experience must be between 0 and 50.',
        'chk_freelancer_skills_years'     => 'Years of experience must be between 0 and 50.',
        'chk_freelancer_services_price'   => 'The starting price must be greater than zero.',
        'chk_freelancer_services_days'    => 'Delivery time must be at least one day.',
        'chk_projects_budget'             => 'Budget must be greater than zero.',
        'chk_proposals_bid'               => 'Your bid must be greater than zero.',
        'chk_proposals_days'              => 'The number of days must be at least one.',
        'chk_assignments_progress'        => 'Progress must be between 0 and 100%.',
        'chk_reviews_rating'              => 'Please choose a rating from 1 to 5 stars.',
        'chk_payments_amount'             => 'The payment amount must be greater than zero.',
        'chk_disputes_resolution'         => 'Please write a resolution before closing the dispute.',
    ];
    foreach ($friendly as $constraint => $text) {
        if (str_contains($driverMsg, $constraint)) {
            return $text;
        }
    }

    $driverCode = (int) ($e->errorInfo[1] ?? 0);
    if ($driverCode === 1451) {                // row is referenced by a foreign key (RESTRICT)
        return 'This item is in use, so it cannot be deleted.';
    }
    if ($driverCode === 1452) {
        return 'One of the selected items no longer exists. Please refresh the page and try again.';
    }

    error_log('[HireMind] Database error: ' . $e->getMessage());
    return APP_DEBUG ? 'Database error: ' . $driverMsg : 'Something went wrong while saving. Please try again.';
}
