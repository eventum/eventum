# Repository guide

## Architecture

- This is one hybrid application, not a package monorepo. Modern PSR-4/Symfony code is in `src/`; legacy global classes remain in `lib/eventum/` via Composer classmap autoloading.
- Symfony is intentionally fixed to 4.4. PHP 7.3 is the Composer resolution and CI compatibility baseline, even though the manifest declares PHP 7.3-8.2; do not introduce Symfony 5+ or PHP features unavailable in 7.3.
- Web requests enter through `htdocs/index.php`; CLI commands enter through `bin/console.php`. Both load `init.php`, whose setup checks, global configuration, extension boot, and event dispatch are required behavior.
- `htdocs/` is the public root. Legacy-looking `.php` URLs are commonly Symfony routes from `res/routes.yml`, not standalone entrypoints.
- Extensions can add autoloaders, services, routes, and container configuration. Check extension wiring before assuming behavior is owned only by `src/`.
- `res/` owns Symfony configuration and asset sources, `config/` contains installation-local configuration, `db/` contains Phinx migrations/seeds, and `var/` is runtime state.

## Toolchain and assets

- CI tests PHP 7.3 and 7.4 against Percona 5.7, although `composer.json` also declares PHP 8.0-8.2 compatibility.
- Frontend tooling requires Node 16 and uses a Yarn v1 lockfile. On Homebrew systems, `.envrc` prepends `node@16`; it also optionally loads `.envrc.local`.
- `composer assets` runs `yarn` and a development build. Use `yarn run watch` for live rebuilding and `yarn run prod` for production assets.
- Asset sources are under `res/assets`, with selected dependencies copied from `node_modules`; Laravel Mix writes generated bundles and copies into `htdocs/`. Change the inputs or `webpack.mix.js`, not generated output.

## Tests and checks

- CI setup order is significant:
    - `composer validate`
    - `composer install --prefer-dist --no-progress --no-suggest`
    - In a disposable test checkout, `cp -p tests/ci/*.php config` (this can overwrite local configuration)
    - `vendor/bin/phinx migrate -e test`
    - `vendor/bin/phinx seed:run -e test`
    - `PHPUNIT_EXCLUDE_GROUP='ldap,imap,logger,mail,api,locale,date,crypto,flaky' composer test`
- Run a focused PHPUnit file with `composer test -- tests/Path/ExampleTest.php`, or one test with `composer test -- tests/Path/ExampleTest.php --filter TestName`. Set `PHPUNIT_EXCLUDE_GROUP` separately when reproducing CI. Database tests need equivalent test configuration plus migrations and seeds; do not blindly replace an installed instance's `config/`.
- `make test` invokes a bare `phpunit`; it does not reproduce CI database setup or CI's excluded groups. Prefer `composer test`.
- Codeception is separate from the PHPUnit CI path and defaults to database `e_test`, user `mysql`, and an empty password; do not assume the CI database credentials apply to it.
- `vendor/bin/phing` runs the default repository-wide PHP syntax check when Phing is installed. `make phpcs-fix` mutates all Git-tracked files selected by `.php_cs`; inspect its diff.

## Generated and operational files

- Translation generation is under `localization/`. `make pot` requires `vendor/bin/tsmarty2c.php` plus GNU gettext tools and uses a temporary `localization/workdir`; `make -C localization` compiles `.po` files to `.mo`, while `make -C localization LINGUAS.php` regenerates the language map.
- `php bin/upgrade.php` applies pending Phinx migrations and clears Symfony cache; it operates on an installed instance.
- Do not run `make snapshot` without maintainer authorization: it force-pushes a temporary `snapshot` tag to `git@github.com:eventum/eventum.git`.

## Formatting

- Declare parameter and return types on new PHP methods using PHP 7.3-compatible syntax. Use PHPDoc for details the signature cannot express, such as array shapes, and omit redundant `@param` and `@return` types.
- Follow `.editorconfig`: four spaces by default, two spaces for `*.tpl.html` and YAML, tabs for Makefiles and shell/XML/JSON, and a 120-column limit for PHP.
