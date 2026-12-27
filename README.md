# Laravel Encrypted API Logs

Logs the API calls your app receives and makes, with encrypted bodies and hidden secrets.

[![Version](https://img.shields.io/packagist/v/webmonks/laravel-encrypted-api-logs.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-encrypted-api-logs)
[![Downloads](https://img.shields.io/packagist/dt/webmonks/laravel-encrypted-api-logs.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-encrypted-api-logs)
[![Stars](https://img.shields.io/github/stars/webmonks-technologies/laravel-encrypted-api-logs?style=flat-square&label=stars)](https://github.com/webmonks-technologies/laravel-encrypted-api-logs)
![Laravel](https://img.shields.io/badge/Laravel-8%20to%2013-ff2d20?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-%5E7.4%7C%5E8.0-777bb4?style=flat-square)

**[Open the interactive guide](https://webmonks-technologies.github.io/laravel-encrypted-api-logs/)** to pick your Laravel version and copy the matching steps.

![All calls](docs/list.png)

<details>
<summary>More screenshots</summary>

![One call, decrypted](docs/call.png)

</details>

## Versions

| Laravel | PHP that Laravel supports | This package |
|---|---|---|
| 13 | 8.3 to 8.5 | Tested on PHP 8.5 |
| 12 | 8.2 to 8.5 | Tested on PHP 8.4 |
| 11 | 8.2 to 8.4 | Tested on PHP 8.2 |
| 10 | 8.1 to 8.3 | Tested on PHP 8.1 |
| 9 | 8.0 to 8.2 | Tested on PHP 8.0 |
| 8 | 7.3 to 8.1 | Tested on PHP 7.4 |

Package PHP requirement: `^7.4|^8.0`. The full test suite passes on every version marked as tested, with SQLite and MySQL.

## Setup

### 1. Install

Calls made with the Laravel HTTP client are logged from now on.

```bash
composer require webmonks/laravel-encrypted-api-logs
php artisan migrate
```

### 2. Give the logs their own key

Recommended. Without it, `APP_KEY` is used. Keep the key safe: logs cannot be read without it.

```bash
php artisan key:generate --show   # copy the result into .env

API_LOGS_KEY=base64:...
```

### 3. Log incoming calls

```php
Route::middleware('api.log')->group(function () {
    // your API routes
});
```

### 4. Choose who can open the logs

Use your own rule here. Until this gate exists, `/api-logs` returns 403 for everyone.

```php
// app/Providers/AppServiceProvider.php, in boot()
Gate::define('viewApiLogs', fn ($user) => $user->is_admin);
```

### 5. Open the viewer

```text
https://your-app.test/api-logs
```

## Usage

<details>
<summary><strong>Hide more fields</strong></summary>

Write names in lower case without `-` or `_`. Publish the config first with `php artisan vendor:publish --tag=api-logs-config`.

```php
// config/api-logs.php
'mask' => [..., 'bankaccount', '*salary*'],
```

</details>

<details>
<summary><strong>Skip some URLs</strong></summary>

```php
'except' => ['*/api/health', 'https://maps.example.com/*'],
```

</details>

<details>
<summary><strong>Turn parts off</strong></summary>

```env
API_LOGS_ENABLED=false    # everything
API_LOGS_OUTGOING=false   # only calls your app makes
```

</details>

<details>
<summary><strong>Keep logs for longer</strong></summary>

The default is 30 days. Old logs are deleted daily if the Laravel scheduler runs on your server. You can also run `php artisan api-logs:clean`.

```env
API_LOGS_KEEP_DAYS=90
```

</details>

<details>
<summary><strong>Read a log in code</strong></summary>

```php
$log = Webmonks\ApiLogs\ApiLog::query()->latest('id')->first();
$log->request['body'];   // decrypted
$log->response['body'];
```

</details>

## Settings

Publish the config with `php artisan vendor:publish --tag=api-logs-config`.

| Setting | `.env` | Default | What it does |
|---|---|---|---|
| `enabled` | `API_LOGS_ENABLED` | `true` | Turns all logging on or off |
| `key` | `API_LOGS_KEY` | `APP_KEY` | Encryption key for the logs |
| `connection` | `API_LOGS_CONNECTION` | default connection | Database connection for the logs |
| `queue` | `API_LOGS_QUEUE` | none | Name of the queue that writes the logs. Empty writes them directly. |
| `table` | | `api_logs` | Table name. Set it before you migrate. |
| `outgoing` | `API_LOGS_OUTGOING` | `true` | Log calls your app makes |
| `except` | | none | URLs to skip. `*` matches anything. |
| `mask` | | passwords, tokens, OTPs, keys, PAN and more | Fields to hide before encryption |
| `max_body_kb` | | `64` | Larger bodies are not stored, only their size |
| `keep_days` | `API_LOGS_KEEP_DAYS` | `30` | Delete older logs. `null` keeps everything. |
| `viewer.enabled` | | `true` | Turns the viewer on or off |
| `viewer.path` | | `api-logs` | Address of the viewer |
| `viewer.middleware` | | `web` | Middleware for the viewer |

### Write logs through the queue

Set the name of a queue, and keep a worker running for it:

```ini
API_LOGS_QUEUE=default
```

- The bodies are encrypted first, so the queue and the failed jobs table never hold them readable.
- If the queue cannot be reached, the log is written directly.
- Logs of incoming calls are already written after the response is sent. The queue helps most when your app makes many outgoing calls, or when the log database is slow.
- SQS limits the size of a message. Lower `max_body_kb` if large bodies are refused. Those logs are written directly.

## What is encrypted

| Encrypted | Readable, so you can filter |
|---|---|
| Headers | Method and URL without its query string |
| Query string | Status and duration |
| Request body | User id and IP address |
| Response body | Direction and date |

## Recipes

**Find failed calls to one service**

```php
use Webmonks\ApiLogs\ApiLog;

ApiLog::query()
    ->where('direction', 'outgoing')
    ->where('url', 'like', 'https://api.example.com/%')
    ->where(fn ($query) => $query->where('status', '>=', 400)->orWhereNull('status')) // null: no response
    ->latest('id')
    ->get();
```

**Find slow calls**

```php
ApiLog::query()->where('duration_ms', '>', 2000)->latest('id')->get();
```

`request` and `response` are left out of `toArray()` and JSON, so decrypted data does not leak by accident.

## Problems and fixes

| Problem | Fix |
|---|---|
| `/api-logs` shows 403 | Define the `viewApiLogs` gate and sign in as a user it allows |
| Incoming calls are missing | Add the `api.log` middleware to those routes |
| Outgoing calls are missing | Only Laravel's HTTP client (`Http::get()` and similar) is logged, not cURL or Guzzle used directly |
| A log cannot be decrypted | The key changed after it was written. Put the old key back to read it. |
| The body says "not stored" | It was not JSON or form data, or it was over `max_body_kb` |
| Old logs are not deleted | Laravel's scheduler must be running on the server |

## Good to know

- Headers, query strings and bodies are encrypted. The URL path, status, time, duration, user id and IP address are not, so you can filter by them. Do not put secrets in a URL path.
- Passwords, tokens, OTPs, API keys, PAN and Aadhaar fields are replaced by `[hidden]`, and card numbers by `[card]`, before encryption.
- Secrets in fields with unusual names are not recognised. Add those names to `mask`.
- Only JSON and form bodies are stored. For XML, plain text, files and bodies over 64 KB, only the type and size are kept.
- Calls made with cURL or Guzzle directly are not logged, only calls made with the Laravel HTTP client.
- Anyone who has the key and the database can read the logs.
- An outgoing call logged inside a database transaction is lost if that transaction rolls back. Set `API_LOGS_CONNECTION` to a separate connection to keep it.

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2015, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Laravel Log Viewer](https://github.com/damku999/LaraLogViewer), [Exception Email](https://github.com/damku999/excptionemail), [Exception Notifier](https://github.com/damku999/exception-notifier), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules), [India Toolkit](https://github.com/webmonks-technologies/india-toolkit), [Laravel Document Numbers](https://github.com/webmonks-technologies/laravel-document-numbers), [Laravel Activity Log](https://github.com/webmonks-technologies/laravel-activitylog).

## License

MIT. See [LICENSE.md](LICENSE.md).

This package also exists for [Go](https://github.com/webmonks-technologies/laravel-encrypted-api-logs-go) and [Rust](https://github.com/webmonks-technologies/laravel-encrypted-api-logs-rust), and there is a [Filament plugin](https://github.com/webmonks-technologies/filament-encrypted-api-logs).
