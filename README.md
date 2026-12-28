arctic-api
==========

PHP and JavaScript based interfaces to the Arctic Reservations v2 API.

PHP
---

These classes make it easy to access data from Arctic Reservations and make changes, all via a
PHP object oriented interface. The files include support for OAuth 2.0 authentication, as well
as access to the REST API to browse, create (insert), read (load), update and delete objects.

Initial classes are provided for common API endpoints, comments provide documentation on common
fields (although fields may vary based on system configuration) and examples show basic usage.

To use these functions, you must have both client credentials and API credentials. If you are
an Arctic Reservations customer, please contact support for this information.

The full API reference is at <https://arcticres.github.io/arctic-api-docs/>.

Support for:

* Persons
* Person metadata - addresses, phone numbers, email addresses, notes
* Inquiries
* Tasks
* Invoices
* Invoice data - groups, items, transactions
* Activities
* Reservations
* Reservation members (guests)
* Trips
* Trip types
* Trip pricing levels, add-ons and fees
* Guides
* Guide schedule entries
* Rentals
* Rental includes
* Rental items
* Rental item pricing levels
* Inventory items and allocations
* Accounting transactions and sales
* Accounts, tax rates, countries, form fields, shipping classes and methods, tax rules
* Business groups
* Evaluation Responses
* Trip Form Responses
* Payment requests
* The change log (`\Arctic\ChangeLog`), to ask only for what changed
* Checking the signature of a webhook (`\Arctic\Webhook`)

Requires PHP 7.4 or newer, with the curl and json extensions. Tested on PHP 7.4, 8.3, 8.4 and 8.5.

### Getting started

Load `includes/Api.php` (or use Composer's autoloader; the package name is `arctic/arctic2api`) and call
`\Arctic\Api::init()` once:

```php
require 'includes/Api.php';

\Arctic\Api::init('INSTALLATION_NAME', 'API_USERNAME', 'API_PASSWORD', array(
    'client_id'     => 'CLIENT_ID',
    'client_secret' => 'CLIENT_SECRET'
));

$person = \Arctic\Model\Person\Person::load(123);
echo $person->namefirst;
```

The `examples` folder has a short script for each common task.

### Reading many records

Use `\Arctic\Iterator` to read a whole list. It fetches one page at a time (up to 200 records) and, for a query,
sorts by ID unless the query has its own `ORDER BY`, so that no record is skipped or read twice.

```php
foreach (\Arctic\Iterator::query('Arctic\Model\Person\Person', 'iscustomer = TRUE') as $person) {
    // ...
}
```

To keep a copy of the data up to date, do not read whole lists again on a timer. Ask for what changed with
`\Arctic\ChangeLog` (see `examples/changelog.php`), or have Arctic Reservations call you with a webhook
(see `examples/webhook_receive.php`).

### The usage limit

The API limits how much work one API client can ask for. When the limit is reached the API answers with status 429
and the number of seconds to wait. The library handles this for you: it waits that long and sends the request
again, by default up to 3 times per request and never longer than 60 seconds at a time. If the limit still applies
it raises `\Arctic\Exception\RateLimited`, whose `getRetryAfter()` gives the number of seconds to wait.

Both settings can be changed in the last argument of `\Arctic\Api::init()`:

```php
'rate_limit_retries'  => 3,   // 0 turns the waiting off
'rate_limit_max_wait' => 60   // seconds
```

### Errors

Every error is an `\Arctic\Exception`. For an error that came from an API response, `getCode()` is the HTTP status.

| Exception | Meaning |
|---|---|
| `Exception\BadRequest` (400) | The request could not be read, for example a query with a mistake in it. |
| `Exception\Unauthorized` (401) | Signing in failed. |
| `Exception\Forbidden` (403) | Not signed in, or the API client is not allowed to do this. |
| `Exception\NotFound` (404) | No such record, or no such API call. |
| `Exception\NotAcceptable` (406) | The API refused the request. |
| `Exception\RateLimited` (429) | The usage limit is still in force after waiting. |
| `Exception\Server` (500 and above) | Something went wrong at Arctic Reservations. |
| `Exception\Connection` | The installation could not be reached. |
| `Exception\Parse` | The response could not be read. |

### Tests

```
php tests/run.php            # offline tests, nothing else needed
php tests/run.php --live     # also read-only tests against an installation
php tests/run.php --write    # also tests that create, change and delete records
```

The live tests take the installation from `tests/config.php` (copy `tests/config.example.php`). Only ever point
`--write` at a test installation.

JavaScript
----------

The JavaScript reservation widget makes it easy to build custom replacements to the first step
of the online booking process, including the ability to search and filter trips, as well as to
display the initial booking form to get guest and add-on information. The JavaScript
functionality relies on an open (unauthenticated) API for online reservations.

### Version

Version 2.0.0

Version **2.0** brings the library up to date with the API. It needs PHP 7.4 or newer; on older PHP, stay on 1.0.0.

* The usage limit (status 429) is waited out and retried automatically. See "The usage limit" above.
* New record classes: `Inventory\Item`, `Inventory\Allocation`, `Accounting\Transaction`, `Accounting\Sale` and
  `Trip\Fee` (as `$trip->fees` and `$triptype->fees`).
* New methods: `emailTemplates()` on persons, invoices, inquiries and reservations; `email()` on inquiries and
  reservations; `rebuildInvoice()` and `updateAllocations()` on activities; `explain()` on every record class.
* New classes `\Arctic\ChangeLog` and `\Arctic\Webhook`.
* `load()` now sends extra parameters such as `expand`. Before, they were left out of the request.
* The documented fields of every class match what the API returns.
* Runs without notices on PHP 8.

Fixed:

* Reservations and rentals read from a list had no ID, so their guests could not be read and they could not be
  changed or deleted. They are identified by `activityid`; see `Model::getIdField()`.
* `$activity->subactivities` did not load.
* `\Arctic\Iterator` could skip or repeat records when paging a query, and re-read records when the page size was
  under 5.
* A token that expired during a long-running script made one request fail. Tokens are now replaced before they
  expire.
* `authenticateFromAuthorizationCode()` saved the token where it was never read again.

Changes that can affect existing code:

* Exceptions now carry the HTTP status as their code (it used to be 0).
* An HTML error page from the server raises `Exception\Server` (it used to raise `Exception\Parse`), and status 406
  and 429 have their own exception classes (they used to raise the base `\Arctic\Exception`).
* `ActivityLog\Entry::dismiss()` is removed. The API never supported it, so it always failed.
* `Account` no longer documents `rate` and `accountid`, and `Trip\Component` no longer documents `invoicesubitems`:
  the API does not return them.
* A class of your own that extends `ModelSet` or `Iterator` must add the same return types to the methods it
  overrides (`count(): int`, `getIterator(): \Traversable`, `offsetExists(): bool`, `valid(): bool` and so on).

Version **0.8** expands the person model to include a new method (insert or update),
adds guide and guide schedule models, improves the way references are implemented, 
as well as support for both pre-populated or on-demand single references.

Version **0.7** has added a few new models (activities, rentals and reservations), added more
methods to existing models (such as price and availability data for rental items) and
substantially improved error handling by providing different exception types based on
the HTTP status code.

Version **0.6** introduces the JavaScript reservation
widget, as well as a few example implementations.

The repository has also been renamed to remove PHP from the name.

### Authors

**L. Nathan Perkins**

- <https://github.com/nathanntg>
- <http://www.nathanntg.com>