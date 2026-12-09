<?php

/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\Controllers;

use Limbas\app\Framework\Http\Headers;
use Limbas\extra\rest\classes\ErrorHandler;
use Limbas\extra\rest\classes\Request as RestRequest;
use Limbas\extra\rest\classes\RestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;


# TODO:
# Verknüpfungsobjekte: attributes
# Sonderfeldtypen
# Versionierung
# Delete auf ganze Tabelle nur mit Filter erlauben
# 1:1 table relation: später


# ?id=1
# ?id[eq]=1
# ?kontaktetest[id]=1
# ?kontaktetest[id][eq]=1

class ApiController extends AbstractController
{

    public function get(Request $request, string $table, ?string $id = null, ?string $field = null): Response
    {
        if ($request->getMethod() === 'OPTIONS') {
            return $this->preflight();
        }
        return $this->handle($request, 'GET', $table, $id, $field);
    }

    public function post(Request $request, string $table, ?string $id = null, ?string $field = null): Response
    {
        return $this->handle($request, 'POST', $table, $id, $field);
    }

    public function put(Request $request, string $table, ?string $id = null, ?string $field = null): Response
    {
        return $this->handle($request, 'PATCH', $table, $id, $field);
    }

    public function patch(Request $request, string $table, ?string $id = null, ?string $field = null): Response
    {
        return $this->handle($request, 'PATCH', $table, $id, $field);
    }

    public function delete(Request $request, string $table, ?string $id = null, ?string $field = null): Response
    {
        return $this->handle($request, 'DELETE', $table, $id, $field);
    }

    public function mainRest(): Response
    {
        return $this->errorResponse(410, '/main_rest.php has been removed. Use /api/ instead.');
    }

    public function notFound(Request $request, string $path): Response
    {
        if ($request->getMethod() === 'OPTIONS') {
            return $this->preflight();
        }
        return $this->errorResponse(404, 'No API route matches api/' . $path);
    }

    private function errorResponse(int $code, string $message): Response
    {
        ErrorHandler::addError($code, $message);
        return $this->json(ErrorHandler::getErrorResponse(), $code, (new Headers())->getAccessControlHeaders())
            ->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function preflight(): Response
    {
        return new Response('', 204, (new Headers())->getPreflightHeaders());
    }


    private function handle(Request $request, string $method, string $table, ?string $id = null, ?string $field = null): JsonResponse
    {
        if (!defined('IS_REST')) {
            define('IS_REST', true);
        }

        require_once(COREPATH . 'gtab/gtab.lib');
        require_once(COREPATH . 'gtab/gtab_type_erg.lib');

        $headers = [];
        $controlHeaders = (new Headers())->getAccessControlHeaders();
        $query = $request->query->all();
        try {
            ErrorHandler::registerShutdownHandler();

            $restRequest = new RestRequest($method, $table, $id, $field, $query);
            $requestHandler = $restRequest->getHandler();
            $response = $requestHandler->getAnswer();

            ErrorHandler::unregisterShutdownHandler();
            ErrorHandler::checkLmbLog();

            # errors logged by the underlying calls become a normal error response
            if (ErrorHandler::getErrors()) {
                $response = ErrorHandler::getErrorResponse();
                $responseCode = ErrorHandler::getStatus();
            } else {
                $headers = $requestHandler->getHeaders();
                $responseCode = $requestHandler->getResponseCode();
            }

        } catch (RestException $e) {
            ErrorHandler::unregisterShutdownHandler();
            ErrorHandler::addError($e->getCode(), $e->getMessage());
            $response = ErrorHandler::getErrorResponse();
            $responseCode = ErrorHandler::getStatus();
        } catch (Throwable $t) {
            # never fall through to the kernel's HTML error page for an API route
            ErrorHandler::unregisterShutdownHandler();
            ErrorHandler::addError(500, $t->getMessage());
            $response = ErrorHandler::getErrorResponse();
            $responseCode = 500;
        }

        $headers = array_merge($headers, $controlHeaders);

        return $this->json($response, $responseCode, $headers)->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

}
