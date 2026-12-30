<?php

namespace Arctic;

/**
 * Class Iterator
 * @package Arctic
 * A generic iterator that enables paginating over any `Model::browse` or `Model::query` method by automatically
 * advancing through all available pages.
 */
class Iterator implements \Iterator
{
	protected $_model_class;
	protected $_function;
	protected $_arguments;

	/**
	 * @var ModelSet
	 */
	protected $_results;
	protected $_index_results;
	protected $_index_all;

	protected $_number_per_page = 100;
	protected $_pause;

	/**
	 * The most rows the API returns in one page.
	 */
	const MAX_NUMBER_PER_PAGE = 200;

	protected function __construct($model_class, $function, ...$arguments) {
		$this->_model_class = $model_class;
		$this->_function = $function;
		$this->_arguments = $arguments;
	}

	/**
	 * @param string $model_class
	 * @return Iterator
	 */
	public static function browse($model_class) {
		return new self($model_class, 'browse');
	}

	/**
	 * @param string $model_class
	 * @param string $query
	 * @return Iterator
	 */
	public static function query($model_class, $query) {
		// without a sort order the API does not promise the same order from one page to the next, so paging could
		// skip or repeat records; sort by the ID unless the query already has a sort order
		if (!preg_match('/\bORDER\s+BY\b/i', $query)) {
			$query .= ' ORDER BY ' . $model_class::getIdField();
		}

		return new self($model_class, 'query', $query);
	}

	/**
	 * Time to pause before fetching the next page in microseconds. Only required if concerned about network congestion
	 * or fetching hundreds of pages of results (in which case rate limits may effect requests).
	 * @param int $pause
	 */
	public function setPause($pause) {
		$this->_pause = $pause;
	}

	/**
	 * Number of results per page.
	 * @param int $number_per_page
	 */
	public function setNumberPerPage($number_per_page) {
		// the API quietly falls back to 50 for values it does not accept, so keep to the range it does
		$this->_number_per_page = max(1, min(self::MAX_NUMBER_PER_PAGE, (int)$number_per_page));
	}

	protected function _fetchNextResults() {
		// is continuing pagination? or new pagination?
		if (isset($this->_results)) {
			$start = $this->_results->getStart();
			$total = $this->_results->getTotal();

			// advance by the rows that actually came back: the API can return a different page size than was asked
			// for (a query with a page size under 5 returns 50 rows)
			$number = count($this->_results);

			// don't bother fetching
			if (($start + $number) >= $total) {
				return false;
			}

			// advance next start
			$next_start = $start + $number;

			// pause
			if ($this->_pause) usleep($this->_pause);
		}
		else {
			$next_start = 0;
		}

		// local variables
		$model_class = $this->_model_class;
		$function = $this->_function;

		// make arguments
		$arguments = $this->_arguments;
		$arguments[] = [
			'start' => $next_start,
			'number' => $this->_number_per_page
		];

		// call next page
		/** @var ModelSet $results */
		$results = $model_class::$function(...$arguments);

		// store results
		$this->_results = $results;
		$this->_index_results = 0;

		// no results?
		if (0 === $results->count()) {
			return false;
		}

		return true;
	}

	#[\ReturnTypeWillChange]
	public function current() {
		return $this->_results[$this->_index_results];
	}

	public function next(): void {
		// increment index
		$this->_index_results++;
		$this->_index_all++;
	}

	#[\ReturnTypeWillChange]
	public function key() {
		return $this->_index_all;
	}

	public function valid(): bool {
		// fetch results
		if (null === $this->_index_results || $this->_index_results >= count($this->_results)) {
			// fetch next results return false if there are no additional results
			if (!$this->_fetchNextResults()) return false;
		}

		return true;
	}

	public function rewind(): void {
		$this->_results = null;
		$this->_index_results = null;
		$this->_index_all = 0;
	}
}
