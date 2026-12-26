<?php

/*
 * This file is part of the Eventum (Issue Tracking System) package.
 *
 * @copyright (c) Eventum Team
 * @license GNU General Public License, version 2 or later (GPL-2+)
 *
 * For the full copyright and license information,
 * please see the COPYING and AUTHORS files
 * that were distributed with this source code.
 */

namespace Eventum\Monolog;

use Eventum\ServiceContainer;
use Psr\Log\LogLevel;
use Throwable;

/**
 * Framework-level PHP error and exception handler.
 *
 * Logs uncaught exceptions (including type errors) and PHP errors via the
 * Symfony container logger. Legacy scripts bypass Symfony's HttpKernel, so
 * Symfony's native error handling does not apply to them. Kernel boot is
 * deferred until an error actually occurs to avoid overhead on normal requests.
 */
class ErrorHandler
{
    /**
     * Register the exception and error handlers for the request.
     */
    public static function register(): void
    {
        set_exception_handler([new self(), 'handleException']);
        set_error_handler([new self(), 'handleError'], E_ALL);
    }

    /**
     * Handle uncaught exceptions (including TypeError).
     */
    public function handleException(Throwable $e): void
    {
        try {
            ServiceContainer::getLogger()->error(
                'Uncaught Exception {class}: "{message}" at {file} line {line}',
                [
                    'exception' => $e,
                    'class' => get_class($e),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );
        } catch (Throwable $t) {
            error_log('Eventum error handler failed: ' . $t->getMessage());
        }

        exit(255);
    }

    /**
     * Handle PHP errors (warnings, notices, etc.).
     */
    public function handleError(int $code, string $message, string $file = '', int $line = 0, array $context = []): bool
    {
        if (!(error_reporting() & $code)) {
            return false;
        }

        try {
            $level = match ($code) {
                E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR => LogLevel::ERROR,
                E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => LogLevel::WARNING,
                E_NOTICE, E_USER_NOTICE, E_STRICT => LogLevel::NOTICE,
                E_DEPRECATED, E_USER_DEPRECATED => LogLevel::NOTICE,
                E_RECOVERABLE_ERROR => LogLevel::ERROR,
                default => LogLevel::ERROR,
            };

            ServiceContainer::getLogger()->log(
                $level,
                '{message} at {file} line {line}',
                [
                    'message' => $message,
                    'file' => $file,
                    'line' => $line,
                    'code' => $code,
                ]
            );
        } catch (Throwable $t) {
            error_log('Eventum error handler failed: ' . $t->getMessage());
        }

        return true;
    }
}
