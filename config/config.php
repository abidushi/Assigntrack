<?php
/**
 * config.php
 * App-wide settings for AssignTrack.
 * This file contains constants only: no database passwords and no logic.
 * (Database settings live in config/database.php.)
 */

// Turn on strict type checking for this file, which helps catch mistakes early.
declare(strict_types=1);

// Set the default timezone so every date and time function uses Bangladesh time.
// Deadlines and "overdue" checks depend on this being correct.
date_default_timezone_set('Asia/Dhaka');

// The name of the application, shown in the navbar, page titles and emails.
define('APP_NAME', 'AssignTrack');

// The root web address of the project, with NO trailing slash.
// Use it to build links, e.g. BASE_URL . '/login.php'.
// Change this value when you deploy to a real server.
define('BASE_URL', 'http://localhost/assigntrack');

// How many tasks to show on one page of the task list (used for pagination).
define('ITEMS_PER_PAGE', 10);

// A task is "due soon" if its deadline is within this many days from now.
define('DUE_SOON_DAYS', 3);