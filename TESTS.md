# Pods Tests

## Setup

Before you run tests, you'll want to ensure you run the composer install:

```
composer install
```

Now you'll want to ensure you have a local WP/DB set up. Once you confirm you have that done, you can setup your .env.local file. Copy the `.env.example` file to `.env.local` and fill in your local paths and DB connection information.

Copy the `codeception.example.yml` file to `codeception.yml`, and you're all set to run tests.


## Running Tests

Running tests is pretty simple, you just run the codeception command `codecept` and which suite to run:

```
vendor/bin/codecept run wpunit -vvv
```

## Testing Traversal (find/field/display)

Running traversal tests requires use a different codeception test suite `wpunit-traversal` which makes use of special configuration files (see tests/codeception/_data/traversal-*.json). These tests have to be run apart from the other tests to prevent pollution of their configurations or data in the much more cleaner `wpunit` tests:

```
vendor/bin/codecept run wpunit-traversal -vvv
```

## Testing NPM

To run the JS tests, you'll want to first follow instructions to [setup nvm/npm](https://gist.github.com/d2s/372b5943bce17b964a79).

Once you have that setup, you can run the npm install:

```
npm install
```

Now you can run the tests:

```
npm run jest
```

## Playwright E2E (real local WordPress)

These tests drive a real WordPress admin/front site (for example `https://test.pods.local`). They create pods, posts, and a page, then tear them down.

1. Install browsers once:

```
npx playwright install
```

2. Copy the example config at the repo root and edit it:

```
cp playwright.config.local.example.json playwright.config.local.json
```

Defaults use `admin` / `admin` and `https://test.pods.local`. Set `wordpressRoot` to your Local site public path and `activeTheme` to the active theme slug (used for the Pods View block fixture). Playwright itself is configured by root `playwright.config.ts`.

3. Run the suite:

```
npm run test:e2e
```

UI mode:

```
npm run test:e2e:ui
```

Record selectors against the configured site:

```
npm run test:e2e:codegen
```

The suite mutates the live site and then deletes the test page, CPT post, CPT pod, and extended Post pod. Failed runs may leave leftovers; the next run attempts hygiene cleanup first.

### CI / wp-env

GitHub Actions runs the same suite against `@wordpress/env` (see `.github/workflows/tests-e2e.yml`) on compatible PHP/WordPress pairs covering Pods minimums and current latests. Invalid crosses (for example PHP 8.4 on WP 6.3, or PHP 7.2 on current WP) are omitted because WordPress itself does not support them.

Locally you can mirror that flow:

```
npx wp-env start
npm run test:e2e:config
npx playwright install chromium
npm run test:e2e
```

`npm run test:e2e:config` writes `playwright.config.local.json` at the repo root using wp-env defaults (`http://localhost:8888`, `admin` / `password`) and discovers `wordpressRoot` / `activeTheme`. Optional overrides: `E2E_BASE_URL`, `E2E_ADMIN_USER`, `E2E_ADMIN_PASSWORD`, `E2E_WORDPRESS_ROOT`, `E2E_ACTIVE_THEME`.
