<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */
namespace Limbas\extra\rest\classes;

use Limbas\extra\rest\classes\RequestHandlers\Delete\DeleteDatasetRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Delete\DeleteRelationRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Get\GetDatasetRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Get\GetRelationRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Get\GetTableRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Patch\PatchDatasetRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Patch\PatchRelationRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Post\PostRelationRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\Post\PostTableRequestHandler;
use Limbas\extra\rest\classes\RequestHandlers\RequestHandler;
use Limbas\app\Framework\Limbas;

class Request {

    /**
     * Allowed request methods
     */
    const ALLOWED_METHODS = array('GET', 'POST', 'PATCH', 'DELETE');

    /**
     * parameters used by api functions
     */
    const API_PARAMETERS = array('page'=>'$page', 'sort'=>'$sort', 'fields'=>'$fields', 'archived'=>'$archived', 'validity'=>'$validity');

    /**
     * @var string the request method
     */
    private $method;

    /**
     * @var int limbas table id
     */
    public $table_id;

    /**
     * @var int|null limbas dataset id
     */
    public $id = null;

    /**
     * @var int|null limbas field id
     */
    public $field_id = null;

    /**
     * @var array query parameters
     */
    public $query_params = array();

    /**
     * @var array reserved parameters for api functions
     */
    public $api_params = array();

    /**
     * @var array request data ($_POST, etc.)
     */
    public $request_data = array();

    /**
     * Request constructor.
     * @param string $method
     * @param string $table_identifier
     * @param int|null $id
     * @param string|null $field_identifier
     * @param array $query_params
     * @throws RestException
     */
    public function __construct($method, $table_identifier, $id=null, $field_identifier=null, &$query_params=array()) {
        # check method
        if (!in_array($method, self::ALLOWED_METHODS)) {
            throw new RestException(null, 405);
        }
        $this->method = $method;

        # get table id from identifier
        $this->table_id = RequestHandler::getTableIDFromIdentifier($table_identifier);

        # parse id
        if ($id) {
            if (is_numeric($id)) {
                $this->id = intval($id);
            } else {
                throw new RestException('Invalid dataset id ' . $id, 400);
            }
        }

        # get field id from identifier
        if ($field_identifier) {
            if (!$this->id) {
                throw new RestException('Relation field without dataset id', 400);
            }
            $this->field_id = RequestHandler::resolveRelationField($this->table_id, $field_identifier);
        }

        # check query params
        if ($query_params) {
            if (is_array($query_params)) {
                foreach ($query_params as $filterFieldIdentifier => &$filterFieldData) {
                    if (in_array($filterFieldIdentifier, self::API_PARAMETERS)) {
                        $this->api_params[$filterFieldIdentifier] = $filterFieldData;
                    } else {
                        $this->query_params[$filterFieldIdentifier] = $filterFieldData;
                    }
                }
            } else {
                throw new RestException('Query parameters must be array', 400);
            }
        }

        try {
            $this->request_data = Limbas::request()->getPayload()->all();
        } catch (\Throwable) {
            throw new RestException('Could not parse request body', 400);
        }
    }

    /**
     * @return RequestHandler
     * @throws RestException
     */
    public function getHandler() {
        switch ($this->method) {
            case 'GET':
                if ($this->id and $this->field_id) {
                    return new GetRelationRequestHandler($this);
                } else if ($this->id) {
                    return new GetDatasetRequestHandler($this);
                } else {
                    return new GetTableRequestHandler($this);
                }

            case 'POST':
                if ($this->id and $this->field_id) {
                    return new PostRelationRequestHandler($this);
                } else if ($this->id) {
                    throw new RestException('Post not allowed to single dataset!', 400);
                } else {
                    return new PostTableRequestHandler($this);
                }

            case 'PATCH':
                if ($this->id and $this->field_id) {
                    return new PatchRelationRequestHandler($this);
                } else if ($this->id) {
                    return new PatchDatasetRequestHandler($this);
                } else {
                    throw new RestException('Patch not allowed to whole table!', 400);
                }

            case 'DELETE':
                if ($this->id and $this->field_id) {
                    return new DeleteRelationRequestHandler($this);
                } else if ($this->id) {
                    return new DeleteDatasetRequestHandler($this);
                } else {
                    throw new RestException('Delete not allowed on whole table!', 400);
                }
        }

        throw new RestException(null, 405);
    }

    /**
     * @return string
     */
    public function buildGetUrl(): string
    {
        return self::buildUrl($this->table_id, $this->id, $this->field_id, array_merge($this->api_params, $this->query_params));
    }

    public static function buildUrl(int $table_id, ?int $id = null, ?int $field_id = null, array $query_params = array()): string
    {
        global $gtab;
        global $gfield;

        $parts = array();
        $parts[] = lmb_strtolower($gtab['table'][$table_id]);
        if ($id) {
            $parts[] = $id;
            if ($field_id) {
                $parts[] = lmb_strtolower($gfield[$table_id]['field_name'][$field_id]);
            }
        }

        $url = '/' . implode('/', $parts);
        if (!empty($query_params)) {
            $url .= '?' . urldecode(http_build_query($query_params));
        }

        return $url;
    }



}
