<?php

namespace Arctic\Exception;

/**
 * Class RateLimited
 * The API usage limit was reached (HTTP 429) and the library did not wait it out, either because the retries were used
 * up or because the wait was longer than the `rate_limit_max_wait` setting.
 */
class RateLimited extends \Arctic\Exception
{
	/**
	 * @var int|null
	 */
	private $_retry_after;

	/**
	 * @internal
	 * @param int|null $retry_after
	 */
	public function setRetryAfter($retry_after) {
		$this->_retry_after = $retry_after;
	}

	/**
	 * The number of seconds the API asked the caller to wait before the next request.
	 * @return int|null
	 */
	public function getRetryAfter() {
		return $this->_retry_after;
	}
}
