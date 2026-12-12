<?php
/**
 * includes/functions.php
 * Small helper functions used across AssignTrack.
 * Load it with: require_once __DIR__ . '/../includes/functions.php';
 */

declare(strict_types=1);

// Load app settings (BASE_URL is used by redirect()).
require_once __DIR__ . '/../config/config.php';

/**
 * Escape a value for safe output inside HTML (prevents XSS).
 * Use it on EVERY piece of user-supplied data you print in a page:
 *   <?= e($task['title']) ?>
 */
function e(string|int|float|null $value): string
{
    // null becomes an empty string; numbers become strings.
    $text = (string) ($value ?? '');

    // ENT_QUOTES escapes both ' and ", ENT_SUBSTITUTE replaces invalid UTF-8
    // characters instead of returning an empty string.
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send the browser to another page, then stop the script.
 * Example: redirect(BASE_URL . '/login.php');
 */
function redirect(string $url, int $statusCode = 302): void
{
    // Remove line breaks to block "header injection" attacks.
    $url = str_replace(["\r", "\n"], '', $url);

    // If the URL points to another website, ignore it and go to our home URL.
    // This prevents "open redirect" abuse.
    $isExternal = preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $url) === 1;
    if ($isExternal && !str_starts_with($url, BASE_URL)) {
        $url = BASE_URL . '/';
    }

    header('Location: ' . $url, true, $statusCode);
    exit; // Without exit, PHP would keep running the rest of the page.
}

/**
 * Send a JSON response with an HTTP status code, then stop the script.
 * Success: jsonResponse(['success' => true, 'data' => $rows]);
 * Error:   jsonResponse(['success' => false, 'message' => 'Not found'], 404);
 */
function jsonResponse(array $payload, int $statusCode = 200): void
{
    try {
        // JSON_THROW_ON_ERROR makes encoding problems throw an exception.
        $json = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    } catch (JsonException $e) {
        error_log('jsonResponse encoding failed: ' . $e->getMessage());
        $statusCode = 500;
        $json = '{"success":false,"message":"Server error."}';
    }

    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff'); // Stops browsers guessing the type.

    echo $json;
    exit;
}

/**
 * Turn a database date/time string into a friendly Asia/Dhaka date.
 * formatDate('2026-12-20 23:59:00')  ->  "20 Dec 2026, 11:59 PM"
 * formatDate('2026-12-20 23:59:00', 'd M Y')  ->  "20 Dec 2026"
 * Returns an empty string if the value is empty or invalid.
 */
function formatDate(?string $dateTime, string $format = 'd M Y, h:i A'): string
{
    if ($dateTime === null || trim($dateTime) === '') {
        return '';
    }

    try {
        // Read the stored value as Dhaka time, then format it.
        $date = new DateTimeImmutable($dateTime, new DateTimeZone('Asia/Dhaka'));
        return $date->format($format);
    } catch (Exception $e) {
        return ''; // Invalid date text: show nothing instead of crashing.
    }
}

/**
 * Calculate remaining or overdue days from today's date in Asia/Dhaka.
 * Returns ['text' => string, 'badge' => string].
 */
function getDeadlineStatusLabel(?string $deadline, string $status = 'Pending'): array
{
    if ($status === 'Completed') {
        return [
            'text'  => 'Completed',
            'badge' => 'success',
        ];
    }

    if ($deadline === null || trim($deadline) === '') {
        return [
            'text'  => 'No deadline',
            'badge' => 'secondary',
        ];
    }

    try {
        $tz = new DateTimeZone('Asia/Dhaka');
        $today = new DateTimeImmutable('today', $tz);
        $dueDateTime = new DateTimeImmutable($deadline, $tz);
        $dueDay = $dueDateTime->setTime(0, 0, 0);

        $diffDays = (int) $today->diff($dueDay)->format('%r%a');

        if ($diffDays < 0) {
            $daysLate = abs($diffDays);
            return [
                'text'  => 'Overdue by ' . $daysLate . ($daysLate === 1 ? ' day' : ' days'),
                'badge' => 'danger',
            ];
        }

        if ($diffDays === 0) {
            return [
                'text'  => 'Due today',
                'badge' => 'warning',
            ];
        }

        return [
            'text'  => 'Due in ' . $diffDays . ($diffDays === 1 ? ' day' : ' days'),
            'badge' => 'info',
        ];
    } catch (Exception $e) {
        return [
            'text'  => 'Invalid date',
            'badge' => 'secondary',
        ];
    }
}