<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */
namespace Limbas\extra\rest\classes;

use Limbas\lib\general\Log\Log;
use Symfony\Component\HttpFoundation\Response;

class ErrorHandler {

    /** @var array{code: int, message: string}[] */
    private static array $errors = [];

    private static bool $shutdownWithoutError = false;

    /**
     * Add an error to the list
     * @param int $code
     * @param string $message
     */
    public static function addError(mixed $code, string $message): void
    {
        self::$errors[] = array('code' => $code, 'message' => $message);
    }

    /**
     * Get all collected errors
     * @return array
     */
    public static function getErrors(): array
    {
        return self::$errors;
    }

    /**
     * The collected errors as a json:api error document
     * {"errors":[{"status":"400","title":"Bad Request","detail":"..."}]}
     */
    public static function getErrorResponse(): array
    {
        return ['errors' => array_map(static function (array $error): array {
            $status = (int) $error['code'];
            $jsonApiError = ['status' => (string) $status];
            if (isset(Response::$statusTexts[$status])) {
                $jsonApiError['title'] = Response::$statusTexts[$status];
            }
            if (($error['message'] ?? '') !== '') {
                $jsonApiError['detail'] = $error['message'];
            }
            return $jsonApiError;
        }, self::$errors)];
    }

    /**
     * HTTP status for the collected errors: the single error's code, or 400 when
     * there is none or several.
     */
    public static function getStatus(): int
    {
        if (count(self::$errors) === 1) {
            return (int) self::$errors[0]['code'];
        }
        return 400;
    }

    /**
     * Collect any messages the Limbas logger accumulated during the request as
     * errors. The caller turns a non-empty error list into the response.
     */
    public static function checkLmbLog(): void
    {
        $log = Log::getLogger()->getLog(true);
        if ($log) {
            foreach ($log as $logEntry) {
                self::addError(400, $logEntry->message);
            }
        }
    }

    /**
     * Registers shutdown function to catch a legacy die()/fatal that bypasses the
     * controller's try/catch.
     */
    public static function registerShutdownHandler(): void
    {
        ob_start();
        register_shutdown_function(function() {
            if (ErrorHandler::$shutdownWithoutError) {
                return;
            }
            ErrorHandler::addError(400, ob_get_clean() ?: '');
            header($_SERVER['SERVER_PROTOCOL'] . ' 400 Bad Request', true, 400);
            echo json_encode(self::getErrorResponse());
            die();
        });
    }

    /**
     * Disarms the shutdown handler once the request finished without a fatal.
     */
    public static function unregisterShutdownHandler(): void
    {
        ErrorHandler::$shutdownWithoutError = true;
        # TODO remove
        $content = ob_get_clean();
        if ($content) {
            echo $content;
        }
    }
}
