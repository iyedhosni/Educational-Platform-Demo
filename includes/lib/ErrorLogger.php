<?php

class ErrorLogger
{
    private const MAX_LOG_SIZE = 5 * 1024 * 1024; // 5MB
    private static string $logFile;

    /**
     * Initialize logger path.
     */
    private static function init(): void
    {
        if (isset(self::$logFile)) {
            return;
        }

        $baseDir = dirname(__DIR__, 1); // includes/
        $logDir = realpath($baseDir . '/../storage/logs');

        if ($logDir === false) {
            $logDir = $baseDir . '/../storage/logs';
        }

        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        self::$logFile = $logDir . '/app-errors.log';
    }

    /**
     * Log error payload to disk with rotation.
     */
    public static function log(array $payload): void
    {
        self::init();

        $payload['timestamp'] = date('c');
        
        // Convert trace array to string if it's an array
        if (isset($payload['trace']) && is_array($payload['trace'])) {
            $payload['trace'] = self::formatTrace($payload['trace']);
        }

        $line = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($line === false) {
            $line = json_encode([
                'timestamp' => $payload['timestamp'] ?? date('c'),
                'message' => 'Unable to encode payload',
            ]);
        }

        self::rotateIfNeeded();
        file_put_contents(self::$logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Format trace array as readable string
     */
    private static function formatTrace(array $trace): string
    {
        $lines = [];
        foreach ($trace as $index => $frame) {
            $file = $frame['file'] ?? 'unknown file';
            $line = $frame['line'] ?? 0;
            $function = $frame['function'] ?? 'unknown function';
            $class = $frame['class'] ?? '';
            $type = $frame['type'] ?? '';
            
            $lines[] = sprintf(
                "#%d %s(%d): %s%s%s()",
                $index,
                $file,
                $line,
                $class,
                $type,
                $function
            );
        }
        return implode("\n", $lines);
    }

    /**
     * Retrieve log entries (newest first) limited to $limit lines.
     */
    public static function getEntries(int $limit = 100): array
    {
        self::init();

        if (!file_exists(self::$logFile)) {
            return [];
        }

        $lines = self::tailFile(self::$logFile, $limit);
        $entries = [];
        foreach ($lines as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return array_reverse($entries); // newest first
    }

    /**
     * Clear the log file contents.
     */
    public static function clear(): void
    {
        self::init();
        file_put_contents(self::$logFile, '');
    }

    /**
     * Provide path for download.
     */
    public static function getLogFilePath(): string
    {
        self::init();
        return self::$logFile;
    }

    private static function rotateIfNeeded(): void
    {
        if (!file_exists(self::$logFile)) {
            return;
        }

        if (filesize(self::$logFile) < self::MAX_LOG_SIZE) {
            return;
        }

        $timestamp = date('Ymd_His');
        $archive = self::$logFile . '.' . $timestamp;
        rename(self::$logFile, $archive);
    }

    /**
     * Read last N lines without loading entire file.
     */
    private static function tailFile(string $file, int $lines): array
    {
        $handle = fopen($file, 'r');
        if (!$handle) {
            return [];
        }

        $buffer = '';
        $chunkSize = 4096;
        $pos = -1;
        $lineCount = 0;

        fseek($handle, 0, SEEK_END);
        $fileSize = ftell($handle);

        while ($lineCount < $lines && $fileSize > 0) {
            $seek = max($fileSize - $chunkSize, 0);
            $chunkLen = $fileSize - $seek;
            fseek($handle, $seek);
            $chunk = fread($handle, $chunkLen);
            if ($chunk === false) {
                break;
            }

            $buffer = $chunk . $buffer;
            $lineCount = substr_count($buffer, PHP_EOL);
            $fileSize = $seek;
        }

        fclose($handle);

        $allLines = explode(PHP_EOL, trim($buffer));
        return array_slice($allLines, max(count($allLines) - $lines, 0));
    }
}


