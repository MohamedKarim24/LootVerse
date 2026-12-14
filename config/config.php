<?php
// Configuration générale du site LootVerse
define('SITE_NAME', 'LootVerse');
define('SITE_SLOGAN', 'Vos univers préférés, dès le réveil.');
define('BASE_URL', 'http://localhost/lootverse/public');
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    error_reporting(0);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
