# Changelog

All notable changes to `nexusphp/mcp-extensions` are documented in this file. The package is a read-only mirror of
[NexusPHP/mcp](https://github.com/NexusPHP/mcp), tagged in lockstep with it, so a version with no entry here has no
change to this package. The changelog of the whole SDK is at
[CHANGELOG.md](https://github.com/NexusPHP/mcp/blob/1.x/CHANGELOG.md).

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
aims to follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://github.com/NexusPHP/mcp/commits/1.x)

## [v1.5.2](https://github.com/NexusPHP/mcp/compare/v1.5.1...v1.5.2) - 2026-12-08

No changes.

## [v1.5.1](https://github.com/NexusPHP/mcp/compare/v1.5.0...v1.5.1) - 2026-11-16

No changes.

## [v1.5.0](https://github.com/NexusPHP/mcp/compare/v1.4.0...v1.5.0) - 2026-11-16

### Added

- `TasksServerExtension` takes the `OperationScopes` that `OperationScopeMiddleware` takes.
- `IdentityAssertionGrant` takes an `$idpCredential`, a `ClientSecretCredential` or a `PrivateKeyJwtCredential`,
  to authenticate the token exchange at an enterprise IdP that requires client authentication. A credential bound
  to an `issuer` is refused unless `$idpIssuer` names the same IdP.
- `IdentityAssertionGrant` takes a `$resourceCredential` to authenticate with `private_key_jwt` at the resource
  authorization server.

### Changed

- `TasksServerExtension` refuses a negative `$defaultTtlMs` or `$defaultPollIntervalMs`.
  Previously, it accepted one.

### Fixed

- A task is bound to the authenticated caller that created it, and `tasks/get`, `tasks/update` and `tasks/cancel`
  refuse another caller's task with `-32602`. Previously, any caller holding a task ID could read, answer or cancel
  it. A custom store implements the new `OwnedTaskStoreInterface` to serve authenticated requests.
- `tasks/get`, `tasks/update` and `tasks/cancel` refuse a token that lacks a scope its task's tool declares, once
  `TasksServerExtension` is given the `OperationScopes`. Previously, a caller whose scope was removed after
  creating a task could still resume the tool through it.
- A UI resource permission (`camera`, `microphone`, `geolocation`, `clipboardWrite`) counts as requested when
  its key holds any value other than `null` or `false`. Previously, a value that was not an object made the
  resource undecodable.
- `AppClient::findAppTools()` logs a warning for each tool it skips because its `_meta.ui` is invalid, to the new
  `$logger` argument. Previously, it skipped silently.
- With `AppsServerExtension` enabled, `build()` refuses a `ui://` resource or template without the
  `text/html;profile=mcp-app` mime type, that mime type outside `ui://`, and a tool or resource whose
  `_meta.ui` does not decode. Previously, only `UiResource` and `UiToolMeta` checked them.
- `DirectorySkill` accepts a prefix segment starting with `_` in a skill path. Previously, it required a
  letter or a digit.
- A task result with a `ttlMs` or `pollIntervalMs` of `0` is accepted when decoded. Previously, it was refused.
- `DirectorySkill` refuses a `SKILL.md` frontmatter over the Agent Skills limits: a `description` over 1024
  characters, a `compatibility` outside 1-500 characters, or `metadata` with a value that is not a string.
  Previously, it served them.
- A `SKILL.md` frontmatter holding an infinite or NaN number is refused when read. Previously, the client's
  frontmatter check could pass one against a different value.
- The enterprise-managed authorization grant sends the requested scopes in the token exchange with the IdP as well.
  Previously, it sent them only to the MCP server's authorization server.
- A failed task carries its error message as `statusMessage` in `tasks/get`. Previously, it carried none.

## [v1.4.0](https://github.com/NexusPHP/mcp/compare/v1.3.0...v1.4.0) - 2026-10-27

No changes.

## [v1.3.0](https://github.com/NexusPHP/mcp/compare/v1.2.1...v1.3.0) - 2026-10-23

### Added

- `Skill` carries the optional `_meta` added by the skills extension.

### Changed

- `ReadResourceDirectoryResult` requires `ttlMs` and `cacheScope`, as the skills extension now does, and
  `SkillStore` fills them from its cache policy. See
  [BREAKING_CHANGES.md](https://github.com/NexusPHP/mcp/blob/1.x/BREAKING_CHANGES.md).

## [v1.2.1](https://github.com/NexusPHP/mcp/compare/v1.2.0...v1.2.1) - 2026-10-18

No changes.

## [v1.2.0](https://github.com/NexusPHP/mcp/compare/v1.1.0...v1.2.0) - 2026-10-13

No changes.

## [v1.1.0](https://github.com/NexusPHP/mcp/compare/v1.0.0...v1.1.0) - 2026-10-05

### Added

- The skills extension (SEP-2640): `SkillsServerExtension` serves skill directories as `skill://` resources, and
  `SkillClient` lists skills and verifies each file it reads.
- `ClientSecretCredential` and `PrivateKeyJwtCredential` take an optional `issuer`. `ClientCredentialsGrant`
  refuses a credential bound to an authorization server other than the one the protected resource names.

## [v1.0.0](https://github.com/NexusPHP/mcp/compare/v0.16.0...v1.0.0) - 2026-09-04

### Added

- The first tagged version of this package, a read-only subtree mirror of `NexusPHP/mcp` tagged in lockstep with
  `nexusphp/mcp`.
- Time is injectable via [`nexusphp/clock`](https://github.com/NexusPHP/clock), a new dependency:
  `ClientCredentialsGrant` and `InMemoryTaskStore` take a `Clock`.
- `TaskClient` holds a server-suggested `pollIntervalMs` to a one-hour ceiling
  (`TaskClient::MAX_POLL_INTERVAL_MS`).

### Changed

- `InMemoryTaskStore`'s `clock` closure is now a `Nexus\Clock\Clock`. See
  [BREAKING_CHANGES.md](https://github.com/NexusPHP/mcp/blob/1.x/BREAKING_CHANGES.md).
- `TaskClient`'s `sleep` closure is now a `delay` (`CancellableDelayInterface`). See
  [BREAKING_CHANGES.md](https://github.com/NexusPHP/mcp/blob/1.x/BREAKING_CHANGES.md).
- The `nexusphp/assert` floor is `^1.5`.
