# Emarsys Client
This is a simple client which acts as a wrapper around the Emarsys API.

Originally, this was a fork of the Emarsys client open-sourced by Snowcap. However, they have long since dissolved, and as such upstream is effectively abandoned.

With this in mind Mention Me (the Iris team) maintain and update this client for use in the monolith.

## Usage
The Emarsys client is included via Composer, and can be found in the monolith's [`composer.json`](https://github.com/mention-me/MentionMe/blob/main/composer.json) file.

At the time of writing, the usage of the client is limited to one single service in the monolith, called [`EmarsysService`](https://github.com/mention-me/MentionMe/blob/main/src/Nora/EmarsysBundle/EmarsysService.php).

It's main purposes are to: 
1. Fetch data for a contact by email (or ID).
2. Fetch lists of running campaigns.
3. Fetch 'Settings' for the Emarsys account.

### Authentication

The client supports two methods:

1. **WSSE** (default): pass the API username and secret. It uses the v2 API (`Client::LIVE_BASE_URL`). Emarsys stops accepting WSSE on 1 February 2027.
2. **OIDC**: pass a bearer token as `accessToken`, and `Client::LIVE_V3_BASE_URL` as the base URL. Emarsys only accepts these tokens on v3.

```php
$client = new Client($httpClient, $requestFactory, $streamFactory, '', '', Client::LIVE_V3_BASE_URL, accessToken: $token);
```

The client doesn't fetch or refresh tokens. The caller fetches them from `https://auth.emarsys.net/oauth2/token` (client credentials grant) and caches them: they last one hour, and the token endpoint is rate limited.

On HTTP 401 the client throws `AuthenticationException` (a `ClientException`), for both methods. A caller holding a cached token can drop it, fetch a new one, and retry.

### Divergence

Over time, in order to keep pace with modern practices, this client has diverged quite substantially from the original upstream client.

The most notable differences are:
1. Official support for PHP 8.2 and above
2. Support for more API endpoints (tailored to our use cases)
3. PSR 4 namespacing
4. Full CI process and many more tests (both unit and integration)

## Testing

Although not extensive, there's a number of tests which cover most of the main use cases for the Emarsys client.

Tests are broken down into two main categories:
1. **Unit** - These test the individual methods of the client, are located in the `tests/Unit` directory, and always mock Emarsys API responses (where required).
2. **Integration** - These test the client's ability to interact with the Emarsys API, are located in the `tests/Integration` directory, and require a valid Emarsys API key to run.
   - `EmarsysTest` uses WSSE on v2: set `EMARSYS_API_USERNAME` and `EMARSYS_API_SECRET`.
   - `EmarsysOidcTest` runs the same tests on v3 with a bearer token: set `EMARSYS_CLIENT_ID` and `EMARSYS_CLIENT_SECRET` (OIDC credentials). CI does not set these yet, so it skips them.
   - Run with `vendor/bin/phpunit tests/Integration`.

The unit tests are much more extensive than the integration tests, particularly in the context of testing responses from the Emarsys API, because the integration tests
are more prone to non-deterministic failures, because they **must** use a sandbox environment which the test harness cannot control the state of (i.e. fixtures).

Any new endpoints or functionality added to the client should have corresponding tests added to the suite.

### Manual Testing

Outside of the automated tests, the client can be manually tested in the monolith.

This can either be **before** or **after** tagging a new release of the client - if its before a release, the commit hash must be used to install the client.

To require a particular **commit** of the Emarsys client, the following command can be run in the monolith's root directory:
```bash
composer require mention-me/Emarsys:dev-<branch name>#<commit hash>
```

To require a particular **tagged release** of the Emarsys client, the following command can be run in the monolith's root directory:
```bash
composer require mention-me/Emarsys:^v<version number>
```

## Releases

Past releases of this client (since Mention Me took over maintenance) are available on the [releases page](https://github.com/mention-me/Emarsys/releases).

### Tagging New Releases

The monolith uses Composer to manage **tagged releases** of the Emarsys client. This is to ensure reproducible builds of the monolith.

New tagged releases _will not_ be picked up, and bumped, by Dependabot. Which means any new changes that need to be released to the monolith require a manual PR to be raised.

To release a new version of the Emarsys client, follow these steps:
- Raise a PR to the client ([example](https://github.com/mention-me/Emarsys/pull/94)).
- Merge these changes into `master` once tests have passed, reviews are complete, and the PR is approved.
- Tag a new release following Semver versioning (e.g. [`v1.8.0`](https://github.com/mention-me/Emarsys/releases/tag/v1.8.0)).
- Raise a PR in the monolith to update the Emarsys client to the new version ([example](https://github.com/mention-me/MentionMe/pull/18800)).

**Note:** For internal dependency bumps (i.e. merging Dependabot PRs to development dependencies) theres no need to tag a new release. Only changes that need to be reflected in the monolith require a new release.