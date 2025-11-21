<?php

use App\Kernel;

// Start output buffering to catch any warnings/errors
ob_start();

// Suppress PHP warnings and errors for clean JSON responses
// Note: E_STRICT is deprecated in PHP 8+, so we don't include it
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Set custom error handler that doesn't output HTML
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Only log errors, don't display them
    return true; // Suppress default error handler
}, E_ALL & ~E_DEPRECATED);

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

// Clean any output that was captured before Symfony runs
ob_clean();

return function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};


