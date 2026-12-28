# Quality checks

**RAN Author Signature technical documentation** · Rockets Are Nostalgic

---

This page is for contributors running local checks on RAN Author Signature. The supported runtime floor is WordPress 6.8 or newer and PHP 8.0 or newer.

## Prerequisites

- Node.js `24.21.0`
- pnpm `11.13.1`
- PHP `8.3` for local quality tooling (matching CI; runtime floor remains PHP 8.0+, with `zip` for release archives)
- Composer 2
- WP-CLI `2.12.0` (required for `pnpm pot` and `pnpm check:generated`)
- Python 3 (used by `composer test` and archive coverage checks)

Install from the committed lockfiles:

```sh
pnpm install --frozen-lockfile
composer install --no-interaction
```

The private `tools/wordpress-build` workspace isolates `@wordpress/scripts` and its compatible peers so build dependencies do not alter the root lint toolchain. Build and start commands still run from the plugin root.

## Ordinary local checks

```sh
pnpm check
pnpm check:generated
composer check
php scripts/build-release.php --check
```

- `composer check` and `pnpm check` also fail when a named function has no docblock, or a documented parameter has no type. JavaScript callbacks and object methods are exempt. A missing `@return` isn't caught, so check for it in review.
- `pnpm check` lints both `package.json` files, every JavaScript file outside the ignored folders in `eslint.config.mjs`, and the block CSS, then checks formatting. It also checks that the generated card styles, `assets/ran-author-signature-ui.css` and the `.json` file beside it, match `@wordpress/ui`. Don't edit those two files. Run `pnpm run build:ui` and commit both.
- `pnpm check:generated` runs `pnpm build` and `pnpm i18n:pot`, then fails if `build/blocks/` or `languages/ran-author-signature.pot` differs from Git.
- `composer check` runs PHP syntax linting (`lint:syntax`) and PHPCS (`standards`) across source code, scripts, and tests, contract tests (`test`), and PHPStan level 5 (`analyze`) targeting PHP 8.0 across the entrypoint, `includes/`, source and generated block templates, scripts, and tests.
- `php scripts/build-release.php --check` builds a temporary archive, validates every version mirror and the runtime allowlist in `release-include.txt`, and discards the file.

Run `pnpm build` and `pnpm i18n:pot` after changing source files under `blocks/` or user-facing strings, then commit the updated `build/blocks/` assets and `languages/ran-author-signature.pot`.

## PHPCS and PHPStan scope

PHPCS and PHPCBF share `phpcs.xml.dist`, inheriting from `rocketsarenostalgic/coding-standards` while keeping this plugin's WordPress 6.8+ / PHP 8.0+ floor, `ran-author-signature` text domain, and narrow file-specific annotations (including standalone CLI scripts and `tests/wp-tests-config.php.template`). Use `composer standards:fix` to apply safe PHPCBF fixes.

PHPStan runs from `phpstan.neon.dist` at level 5 with a 512 MB memory limit and no baseline file. The CI Quality workflow verifies that every PHP file in the release archive is covered by PHPStan's direct roots via `tests/phpstan-archive-coverage.py`.

## Integration, browser, and Plugin Check gates

- `composer test:integration` runs the WordPress PHPUnit suite when `WP_TESTS_DIR` is configured.
- `pnpm release:verify` verifies a built ZIP under `dist/` against the runtime allowlist and version sources.
- `pnpm release:plugin-check` runs WordPress Plugin Check against a built ZIP in an environment where Plugin Check is installed.
- CI runs Plugin Check on the release ZIP through the shared [Plugin Check workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check), and fails on errors and warnings.

## Where next

- [Integration tests](tests/README.md): how to configure `WP_TESTS_DIR`, and the CI compatibility lanes.
- [Release process](RELEASE.md): how Release Please builds, promotes, and prepares archives for WordPress.org.
- [Overview](README.md): what RAN Author Signature does and how site owners install and use it.
- [WordPress.org deployment](wordpress-org/DEPLOYMENT.md): how automated SVN deployment stays gated until directory approval.
