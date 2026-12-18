# Changelog

All notable changes to `nexusphp/mcp-core` are documented in this file. The package is a read-only mirror of
[NexusPHP/mcp](https://github.com/NexusPHP/mcp), tagged in lockstep with it, so a version with no entry here has no
change to this package. The changelog of the whole SDK is at
[CHANGELOG.md](https://github.com/NexusPHP/mcp/blob/1.x/CHANGELOG.md).

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
aims to follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://github.com/NexusPHP/mcp/commits/1.x)

## [v1.5.2](https://github.com/NexusPHP/mcp/compare/v1.5.1...v1.5.2) - 2026-12-08

### Added

- `SuggestedDependencyGuard` is public, so a consumer class can refuse to run without a suggested package or PHP
  extension, with an install hint.

### Fixed

- A `tools/call` whose argument bound by `x-mcp-header` is an object or array, with no `Mcp-Param-{Name}` header, is
  rejected with `HeaderMismatch`. Previously, the header check let it through.

## [v1.5.1](https://github.com/NexusPHP/mcp/compare/v1.5.0...v1.5.1) - 2026-11-16

### Fixed

- A URI whose path, query or fragment runs past about 8 KB, such as a `data:` URI icon, is accepted. Previously,
  matching it exhausted the PCRE JIT stack and it was refused as an invalid URI.

## [v1.5.0](https://github.com/NexusPHP/mcp/compare/v1.4.0...v1.5.0) - 2026-11-16

### Added

- `Annotations::$priority` declares its float range for static analysis.

### Fixed

- Over stdio, a CRLF-terminated line of exactly `maxLineBytes` is accepted. Previously, its `\r` counted against
  the cap.
- The SSE frame size limit counts each frame separately, whatever the chunking. Previously, several small
  frames in one chunk could trip it and a frame split across chunks could exceed it.
- `ElicitRequestUrlParams` accepts any RFC 3986 absolute URI as its `url`, such as a host with an underscore or a
  `urn:`. Previously, it applied PHP's `FILTER_VALIDATE_URL`, which refused them when built and when decoded.
- A resource, resource link, icon or elicitation URI is held to the full RFC 3986 grammar. A malformed authority,
  IP literal, port or percent-encoding is refused. Previously, only the scheme was checked.
- A request's progress notifications, from `reportProgress()` or sent through `$context->sender`, are dropped when
  the value is not above the last one sent, or once the request has completed or been cancelled. Previously, they
  were sent.
- A result with an unrecognised `resultType`, or `task` outside a task-aware `tools/call`, is refused as an invalid
  response. Previously, it was decoded as a complete result.

## [v1.4.0](https://github.com/NexusPHP/mcp/compare/v1.3.0...v1.4.0) - 2026-10-27

No changes.

## [v1.3.0](https://github.com/NexusPHP/mcp/compare/v1.2.1...v1.3.0) - 2026-10-23

### Added

- `CancellableMessageDispatcherInterface`, for a custom dispatcher that `Server::run()`'s cancellation should reach.

### Fixed

- The stdio transports read their first line after the event loop activates watchers registered before
  `start()`, so a signal handler is in place before the first request is answered.

## [v1.2.1](https://github.com/NexusPHP/mcp/compare/v1.2.0...v1.2.1) - 2026-10-18

No changes.

## [v1.2.0](https://github.com/NexusPHP/mcp/compare/v1.1.0...v1.2.0) - 2026-10-13

### Fixed

- The HTTP endpoint checks the `Mcp-Param-*` headers of a tool whose only invalid `x-mcp-header` is a
  `number`-typed one, where it used to skip every header of that tool.

## [v1.1.0](https://github.com/NexusPHP/mcp/compare/v1.0.0...v1.1.0) - 2026-10-05

### Fixed

- The client parses a large Server-Sent Event in time proportional to its size, where one delivered in
  small chunks used to cost quadratic time and stall the event loop.

## [v1.0.0](https://github.com/NexusPHP/mcp/compare/v0.16.0...v1.0.0) - 2026-09-04

### Added

- The first tagged version of this package, a read-only subtree mirror of `NexusPHP/mcp` tagged in lockstep with
  `nexusphp/mcp`.

### Changed

- The `nexusphp/assert` floor is `^1.5`.
