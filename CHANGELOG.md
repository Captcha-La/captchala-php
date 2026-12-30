# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [1.4.0] - 2026-12-30

### Added
- Fraud Prevention for key actions: `Client::risk()` asks for a recommendation (`allow`, `challenge`, `deny`), `Client::outcome()` / `Client::userOutcome()` reports what became of it, `Client::eraseUser()` deletes what is stored about one end user. Answers are `RiskResult`; `recommendationOr()` gives the value you choose when there is no answer.

## [1.3.0] - 2026-12-29

### Added
- End-user identity: `issueServerToken()` and `validate()` take an optional `$identity` array (`uid`, `account`, `email`, `phone`, `scene`).
- `ValidateResult::getBinding()`, `getBindingMatch()` and `hasBindingMismatch()`: the identity bound at issue and whether it is the same user.

## [1.2.10] - 2026-11-29

### Fixed
- CMS widget (bind mode): the automatic submit carries the button the widget is bound to (`bind_to`), not the form's first submit button.
- No deprecation notice on PHP 8.5 (`curl_close()` is only called on PHP 7).

## [1.2.9] - 2026-11-27

### Fixed
- CMS widget (bind mode): the automatic form submit now carries the clicked submit button's name and value, so forms that check it (for example WooCommerce login and register) go through.

## [1.2.8] - 2026-11-27

## [1.2.7] - 2026-11-27

### Changed
- README in Japanese, Korean, Spanish, Portuguese (BR) and German, with a language switcher in every README.

## [1.2.6] - 2026-11-12

### Added
- `setRejectClientOnly(true)`: always reject client-only tokens (`client_` /
  `co_`) without probing, error `client_only_rejected_by_policy`. For actions
  that should fail closed during an outage (login, payment).

### Changed
- Reachability probes for client-only tokens now also cache "unreachable"
  results, for 5 seconds (`UNREACHABLE_CACHE_TTL`), so an outage no longer makes
  every request wait for two probe timeouts. "Reachable" is still cached for 30
  seconds.
- With the APCu extension enabled, the probe cache is shared across PHP-FPM
  workers and only one worker probes an endpoint at a time (the others wait for
  its result, bounded by the probe timeout).
- `issueServerToken()` sends the user IP as `bind_ip`, the name used in the API
  docs. The server still accepts the old `binding_ip`, so older SDK versions keep
  working. The PHP parameter name is unchanged.

## [1.2.5] - 2026-10-27

### Security
- Client-only tokens (`client_`, and now also the web SDK's `co_`) are no
  longer accepted unconditionally. `validate()` probes the main API and then
  the backup API (2s timeout each); if either answers with any HTTP response
  the token is rejected: `isValid()=false`, `isClientOnly()=true`,
  `getError()='client_only_rejected_api_reachable'`. The token is accepted
  (`isValid()=true`, `isClientOnly()=true`) only when both endpoints are
  unreachable. Positive reachability results are cached in-process for 30
  seconds. Previously any string starting with `client_` passed without a
  network call.

### Added
- `Client::PREFIX_CLIENT_WEB` (`co_`), `Client::PREFIX_DEGRADED` (`dg_`),
  `Client::ERROR_CLIENT_ONLY_REJECTED`, `Client::isClientOnlyToken()`.

### Fixed
- A JSON body that is not an object (or a `data` / `error` / `msg` field of an
  unexpected type) no longer throws `TypeError` under `strict_types`; it is
  reported as `request_failed` / `unknown_error`.
- A `code:0` body on a non-2xx HTTP status is never treated as success.
- cURL requests now also set a connect timeout.

### Notes
- `moderationCheck()` / `moderationText()` still send `app_key` / `app_secret`
  in the request body in addition to the auth headers. This is redundant but
  kept for backward compatibility with older server versions.

## [1.2.4] - 2026-06-21

Re-release of 1.2.3 under a fresh tag (the 1.2.3 tag was moved after publish,
so Packagist pinned the pre-fix commit). Same code; use 1.2.4.

### Added
- `ValidateResult::getUserIp()` — end-user IP recorded at solve time.
- `ValidateResult::getCaptchaArgs()` — solve-context echo returned by the
  dashboard: `platform`, `user_ip`, `referer` (web page URL), `pkg` (native app
  id), `solved_at` (unix seconds), `risk_score` (0-100). All informational.

### Changed
- `validate()`'s `$clientIp` is now **optional but recommended** — pass the
  end-user IP if you have it (used for additional risk checks), or omit it.
  The IP is no longer used for an exact solve-vs-submit comparison (which
  rejected legitimate users under CDN + dual-stack IPv4/IPv6). Backward
  compatible: the parameter is unchanged and existing calls keep working.

> Note: 1.2.0–1.2.3 were same-day iterations toward this final shape; 1.2.4 is
> the accurate, stable state.

## [1.0.0] - 2026-05-07

### Added
- `Captchala\Cms\Action` — 13 canonical action constants (login, register,
  comment, checkout, etc.) used by CMS plugins as the `action` argument to
  `Client::issueServerToken()` and the `data-action` widget attribute.
- `Captchala\Cms\Widget::renderHtml($appKey, $serverToken, $action, $opts)` —
  emits the exact `<div data-captchala …>` + `<script>` markup used by every
  CaptchaLa CMS plugin. Optional `product`, `lang`, `hidden_input`, `loader_url`.
- `Captchala\Cms\Errors::standardize(?string $code): string` — maps backend
  error codes to a small set of user-facing English messages. Plugins translate
  these through their host i18n stack.

### Changed
- Stabilised public API at 1.0.0. The `Captchala\Client` surface and all 0.3.x
  features (issueServerToken, moderationCheck/Text, validate w/ client_ip and
  bind_uid) are now committed under SemVer.

### Compatibility
- Strictly additive — every 0.3.0 / 0.2.0 / 0.1.0 call site compiles and
  behaves identically. No breaking changes.

## [0.3.0] - Unreleased

### Added
- `Client::issueServerToken(action, bindingIp?, ttl?, maxUses?, bindUid?): IssueResult` —
  mints a one-time `sct_` server token.
  Hand the returned token to the browser SDK via the `serverToken` prop for
  the recommended production flow (single-use, action-scoped, optionally
  IP/UID-bound).
- `Client::moderationCheck(input, userId?): ModerationResult` — multi-modal
  content moderation. `input` is an array of
  `{type:text|image_url, ...}` items in OpenAI-compatible format.
- `Client::moderationText(text, userId?): ModerationResult` — convenience
  wrapper for plain-text moderation.
- New result classes `IssueResult` and `ModerationResult` mirror the
  `ValidateResult` shape — explicit getters, `toArray()`, error/message
  surfacing.
- Test coverage: transport-mocked happy path + omitted-optional-params +
  upstream-error propagation + transport-failure handling for all three
  new methods (11 new tests, 25 total, 92 assertions).

### Compatibility
- No breaking changes. New methods are additive; existing `validate()`
  call sites are unaffected.

## [0.2.0] - Unreleased

### Added
- `Client::validate()` now accepts an optional third argument
  `?string $clientIp = null`. When non-empty, it is forwarded to the backend
  as `client_ip` so that tokens issued with `bind_ip` can be verified. Empty
  string / `null` skips the field entirely — behaviour unchanged for existing
  call sites.
- `ValidateResult::getUid(): ?string` — returns the `uid` populated by the
  backend when the `pass_token` was issued against a `server_token` with
  `bind_uid`. Integrators can compare this against the expected user ID to
  verify the captcha was solved for the intended account.
- `ValidateResult::toArray()` now includes a `uid` key.
- Test coverage: transport-mocked happy path, client_ip body serialisation
  (present / omitted), uid parsing, `pt_`/`offline_`/`client_` routing,
  transport-failure handling, and upstream error propagation.

### Changed
- Internal refactor: HTTP is abstracted behind a private transport callable
  so tests can mock without Guzzle. Production behaviour (cURL first,
  streams fallback) is unchanged.
- Added `setBaseUrl()`, `setBackupUrl()` and `setTransport()` hooks for tests.
  They are opt-in and have no effect on existing users.

### Compatibility
- No breaking changes. The `validate()` signature adds only an optional
  parameter with a default value; pre-0.2.0 call sites compile and behave
  identically.

## [0.1.0]

- Initial release.
