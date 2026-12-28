<?php

namespace Arctic;

/**
 * Class Exception
 * Base class for every error raised by the library. For errors that came from an API response, `getCode()` returns the
 * HTTP status (for example 400, 403, 404, 429 or 500); otherwise it returns 0.
 */
class Exception extends \Exception
{
	const TYPE_PARSE = -2;
	const TYPE_CONNECTION = -1;
	const TYPE_BAD_REQUEST = 400;
	const TYPE_UNAUTHORIZED = 401;
	const TYPE_FORBIDDEN = 403;
	const TYPE_NOT_FOUND = 404;
	const TYPE_NOT_ACCEPTABLE = 406;
	const TYPE_RATE_LIMITED = 429;
	const TYPE_SERVER = 500;

	/**
	 * @param int|null $type one of the TYPE_ constants, or an HTTP status
	 * @param string $message
	 * @param int $status the HTTP status of the response that caused the error, or 0
	 * @return Exception
	 */
	public static function create($type, $message, $status=0) {
		switch ($type) {
			case self::TYPE_PARSE:
				return new Exception\Parse($message, $status);
			case self::TYPE_CONNECTION:
				return new Exception\Connection($message, $status);
			case self::TYPE_BAD_REQUEST:
				return new Exception\BadRequest($message, $status);
			case self::TYPE_UNAUTHORIZED:
				return new Exception\Unauthorized($message, $status);
			case self::TYPE_FORBIDDEN:
				return new Exception\Forbidden($message, $status);
			case self::TYPE_NOT_FOUND:
				return new Exception\NotFound($message, $status);
			case self::TYPE_NOT_ACCEPTABLE:
				return new Exception\NotAcceptable($message, $status);
			case self::TYPE_RATE_LIMITED:
				return new Exception\RateLimited($message, $status);
			case self::TYPE_SERVER:
				return new Exception\Server($message, $status);
			default:
				// any other 5xx status is a server error
				if (is_int($type) && 500 <= $type && 600 > $type) {
					return new Exception\Server($message, $status);
				}
				return new self($message, $status);
		}
	}
}
