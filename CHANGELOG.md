# Changelog

## [Unreleased]

## [0.2.1] - 2026-12-29

### Security
- Static files: the in-memory cache keeps one entry per file, however the URL is written. Before, each spelling of
  the same path took more memory. Upgrade if you pass `staticRoot`.
- Static files: only what is inside `staticRoot` is served, not a sibling directory whose name starts the same.
- Requires react/http 1.11.1 or later, which fixes CVE-2026-84997 (a malformed chunked body could freeze the server).

### Changed
- `composer.lock` is now committed, so the checks always run against the same dependencies.
- Tested support on PHP 8.4 and 8.5. The flake runs a matrix (8.2, 8.3, 8.4, 8.5) with `nix flake check`, and CI runs it.

## [0.2.0] - 2026-11-25

### Security
- Unhandled exceptions no longer leak internals. `Kernel` answers `500 {"error":"Internal Server Error"}`
  and logs the exception (if the container has a `LoggerInterface`). Pass `debug: true` to the `Kernel`
  constructor to get class, message, file, line and trace in the response while developing.
- `ExceptionTo::array()`, `ExceptionTo::arrayWithShortTrace()` and `JsonResponse::withError()` take an
  `$isDevelopment` flag, **default `false`**: only name, code and message unless you opt in.

### Added
- `ReactHttpServer::init()` accepts `maxBodySize` to lift ReactPHP's 64 KB request body cap.

### Changed
- Uncaught exceptions in handlers now return **500** instead of 418.
- The default error handler logs to stderr instead of `var_dump`.
- Codebase modernised: constructor promotion, `readonly` properties, `resolve()`/`reject()` instead of `Deferred`.
- `php` constraint is now `^8.2`; composer metadata (keywords, homepage, support).

### Upgrading from 0.1
- If you relied on the trace in error responses, construct the kernel with `new Kernel($container, $routes, debug: true)` in development.
- If a client expected 418 for unhandled errors, it now gets 500. Handled errors via `JsonResponse::withError($e)` still default to 418.

## [0.1.0] - 2026-03-12

### Added
- `Kernel` - HTTP request routing via FastRoute with async handler dispatch
- `Router` - JSON-based route configuration
- `ReactHttpServer` - Async HTTP server on ReactPHP with PSR-15 middleware
- `ContainerFactory` - PHP-DI with sensible defaults (Logger, EventLoop, MessageBus)
- `MessageBus` interface + `ReactMessageBus` (async event emitter via futureTick)
- `JsonResponse` helper for JSON HTTP responses
- `RequestDumper` and `ResponseDumper` PSR-15 middleware for debugging
- `ExceptionTo` helper for exception formatting
- `HttpRequestHandler` interface for route handlers
- PHPUnit tests (34 tests)
- PHPStan max level analysis
- GitHub Actions CI (PHP 8.2 + 8.3)
