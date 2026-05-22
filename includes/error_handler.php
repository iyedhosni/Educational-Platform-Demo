<?php

require_once __DIR__ . '/lib/ErrorLogger.php';

class ErrorHandler
{
    public static function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '0');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        // Log all errors, but only stop execution for fatal errors
        $errorId = uniqid('err_', true);
        $errorType = self::getErrorTypeName($severity);
        
        ErrorLogger::log([
            'id' => $errorId,
            'type' => $errorType,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'severity' => $severity,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
            'user_id' => $_SESSION['user_id'] ?? null,
            'url' => $_SERVER['REQUEST_URI'] ?? null,
            'method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
        ]);

        // Only stop execution for fatal errors
        if (self::isFatal($severity)) {
            self::renderFriendlyMessage($errorId);
            exit(1);
        }

        return true; // Continue execution for non-fatal errors
    }

    private static function getErrorTypeName(int $severity): string
    {
        return match($severity) {
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_STRICT => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED',
            default => 'Unknown Error',
        };
    }

    public static function handleException(Throwable $exception): void
    {
        $errorId = uniqid('err_', true);

        ErrorLogger::log([
            'id' => $errorId,
            'type' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'code' => $exception->getCode(),
            'user_id' => $_SESSION['user_id'] ?? null,
            'url' => $_SERVER['REQUEST_URI'] ?? null,
            'method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);

        self::renderFriendlyMessage($errorId);
        exit(1);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error && self::isFatal($error['type'])) {
            $errorId = uniqid('fatal_', true);
            
            ErrorLogger::log([
                'id' => $errorId,
                'type' => 'Fatal ' . self::getErrorTypeName($error['type']),
                'message' => $error['message'] ?? 'Fatal error',
                'file' => $error['file'] ?? __FILE__,
                'line' => $error['line'] ?? 0,
                'severity' => $error['type'],
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
                'user_id' => $_SESSION['user_id'] ?? null,
                'url' => $_SERVER['REQUEST_URI'] ?? null,
                'method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
            ]);

            self::handleException(new ErrorException(
                $error['message'] ?? 'Fatal error',
                0,
                $error['type'],
                $error['file'] ?? __FILE__,
                $error['line'] ?? 0
            ));
        }
    }

    private static function isFatal(int $type): bool
    {
        return in_array($type, [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_CORE_WARNING,
            E_COMPILE_ERROR,
            E_COMPILE_WARNING,
            E_USER_ERROR,
        ], true);
    }

    private static function renderFriendlyMessage(string $errorId): void
    {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "An unexpected error occurred. Reference: {$errorId}" . PHP_EOL);
            return;
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
        echo '<title>Unexpected Error</title>';
        echo '<style>body{font-family:Arial,sans-serif;background:#f8fafc;color:#0f172a;padding:3rem;text-align:center;}';
        echo '.card{max-width:480px;margin:0 auto;background:white;border-radius:12px;padding:2rem;box-shadow:0 15px 35px rgba(15,23,42,0.15);}';
        echo '.muted{color:#64748b;font-size:0.9rem;margin-top:1rem;}</style></head><body>';
        echo '<div class="card">';
        echo '<h1>Something went wrong</h1>';
        echo '<p>An unexpected error occurred. Our team has been notified.</p>';
        echo '<p class="muted">Reference ID: <strong>' . htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8') . '</strong></p>';
        echo '</div></body></html>';
    }
}

ErrorHandler::register();


