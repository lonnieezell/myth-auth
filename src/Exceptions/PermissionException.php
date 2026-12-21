<?php

namespace Myth\Auth\Exceptions;

use CodeIgniter\Exceptions\HTTPExceptionInterface;
use RuntimeException;

/**
 * Thrown when the current user lacks a group or permission that a page
 * requires. The exception code is the HTTP status code (403), so
 * CodeIgniter answers with "403 Forbidden" instead of
 * "500 Internal Server Error".
 */
class PermissionException extends RuntimeException implements ExceptionInterface, HTTPExceptionInterface
{
    /**
     * HTTP status code
     *
     * @var int
     */
    protected $code = 403;

    public static function forNotEnoughPrivilege(): self
    {
        return new self(lang('Auth.notEnoughPrivilege'));
    }
}
