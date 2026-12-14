<?php

namespace EasyTransac\Core;

/**
 * Logger
 *
 * Utility class for event logging, mainly for debugging purposes.
 * Implements the Singleton design pattern.
 *
 * @package EasyTransac\Core
 */
class Logger
{
    /** @var bool Whether logging is enabled */
    protected $active = false;

    /** @var string Log file name */
    protected $logName = 'easytransac-sdk.txt';

    /** @var string Directory path where the log file is stored */
    protected $filePath = '';

    /** @var self|null Singleton instance */
    protected static $instance = null;

    /** Private constructor (singleton) */
    protected function __construct()
    {
    }

    /** Prevent cloning */
    protected function __clone()
    {
    }

    /**
     * Returns the singleton logger instance.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Enables or disables the logger.
     *
     * @param bool $active
     * @return $this
     */
    public function setActive($active): self
    {
        $this->active = $active;
        return $this;
    }

    /**
     * Checks whether the logger is enabled.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Sets the directory path for the log file.
     * Note: Ensure the path includes the trailing directory separator.
     *
     * @param string $path
     * @return $this
     */
    public function setFilePath($path): self
    {
        $this->filePath = $path;
        return $this;
    }

    /**
     * Gets the directory path of the log file.
     *
     * When no path was configured, the system temporary directory is used
     * so that the log never lands in the current working directory, which
     * is often the public web root.
     *
     * @return string
     */
    public function getFilePath(): string
    {
        if ($this->filePath === '' || $this->filePath === null) {
            return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR;
        }

        return $this->filePath;
    }

    /**
     * Deletes the log file if it exists.
     *
     * @return void
     */
    public function delete(): void
    {
        $fullPath = $this->getFilePath() . $this->logName;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    /**
     * Writes a message to the log file (if enabled).
     *
     * Sensitive data (card number, CVV, IBAN, secrets) is masked by
     * LogSanitizer before anything is written. The file is created with
     * 0600 permissions.
     *
     * @param mixed $message Message to log; arrays/objects will be stringified via print_r.
     * @return self|null Returns $this when written, or null if logging is disabled.
     */
    public function write($message): ?self
    {
        if (!$this->active) {
            return null;
        }

        $date = date('Y-m-d H:i:s') . ' - ';

        $message = LogSanitizer::sanitize($message);
        if (is_array($message) || is_object($message)) {
            $message = print_r($message, true);
        }

        $fullPath = $this->getFilePath() . $this->logName;
        if (!$this->prepareFile($fullPath)) {
            return $this;
        }

        @file_put_contents(
            $fullPath,
            $date . $message . PHP_EOL . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        return $this;
    }

    /**
     * Makes sure the log file can be safely appended to:
     *  - a new file is created exclusively, then restricted to 0600 before any write;
     *  - an existing file owned by another user is refused (e.g. pre-created in a
     *    shared temporary directory to read the log);
     *  - an existing file of ours that is readable by others is restricted to 0600.
     * Never emits warnings: debug logging must not disturb the payment flow.
     *
     * @param string $fullPath
     * @return bool True if the file may be written.
     */
    protected function prepareFile(string $fullPath): bool
    {
        clearstatcache(true, $fullPath);

        if (!@file_exists($fullPath)) {
            // Created as 0600 from the start: no window where another user could open it.
            $oldUmask = umask(0077);
            $handle = @fopen($fullPath, 'x');
            umask($oldUmask);
            if ($handle === false) {
                // Lost a creation race or directory not writable / outside open_basedir.
                clearstatcache(true, $fullPath);
                if (!@file_exists($fullPath)) {
                    return false;
                }
            } else {
                fclose($handle);
                @chmod($fullPath, 0600);
                return true;
            }
        }

        if (is_link($fullPath)) {
            return false;
        }

        if (function_exists('posix_geteuid')) {
            $owner = @fileowner($fullPath);
            if ($owner === false || $owner !== posix_geteuid()) {
                return false;
            }
        }

        $perms = @fileperms($fullPath);
        if ($perms !== false && ($perms & 0077) !== 0) {
            @chmod($fullPath, 0600);
        }

        return true;
    }
}
