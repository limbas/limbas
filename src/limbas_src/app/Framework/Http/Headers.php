<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Framework\Http;

use Limbas\lib\db\Database;
use Throwable;

class Headers
{
    private const ALLOWED_HEADERS = 'Origin, X-Requested-With, Content-Type, Accept, Authorization';
    private const ALLOWED_METHODS = 'GET, POST, PUT, PATCH, DELETE, OPTIONS';

    private array $allowed = [];

    public function __construct()
    {
        $this->loadFromDatabase();
    }


    public function addOrigin(string $domain): void
    {
        if (!in_array($domain, $this->allowed)) {
            $this->allowed[] = 'http://' . $domain;
            $this->allowed[] = 'https://' . $domain;
        }
    }

    public function getAccessControlHeaders(): array
    {
        $httpOrigin = $this->getAccessControlOrigin();
        if ($httpOrigin === null) {
            return [];
        }
        return ['Access-Control-Allow-Origin' => $httpOrigin];
    }

    /**
     * CORS headers for a preflight (OPTIONS) response.
     */
    public function getPreflightHeaders(): array
    {
        $headers = $this->getAccessControlHeaders();
        $headers['Access-Control-Allow-Methods'] = self::ALLOWED_METHODS;
        $headers['Access-Control-Allow-Headers'] = self::ALLOWED_HEADERS;
        return $headers;
    }

    private function loadFromDatabase(): void
    {
        try {
            $rs = Database::select('LMB_UMGVAR', ['NORM'], ['FORM_NAME' => 'http_cors_domains']);
            while (lmbdb_fetch_row($rs)) {
                $domainList = lmbdb_result($rs, 'NORM');
                $domains = explode(',', $domainList);
                foreach ($domains as $domain) {
                    $this->addOrigin($domain);
                }
            }
        } catch (Throwable) {
        }
    }

    private function getAccessControlOrigin(): ?string
    {
        $httpOrigin = null;

        if (isset($_SERVER['HTTP_ORIGIN'])) {
            $httpOriginHeader = trim($_SERVER['HTTP_ORIGIN'], '/');
            if (in_array($httpOriginHeader, $this->allowed)) {
                $httpOrigin = $httpOriginHeader;
            }
        }

        return $httpOrigin;
    }

}
