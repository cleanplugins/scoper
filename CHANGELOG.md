# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versions follow the pre-1.0 rule in the README: a breaking configuration or behaviour change bumps the minor version, a fix bumps the patch.

## Unreleased

## 0.3.2 - 2026-12-06

### Added

- `--allow-dirty` lets `--release` package uncommitted changes for a local snapshot. `SCOPER_ALLOW_DIRTY=1` remains as a fallback.

### Fixed

- A `use` of a renamed global class, function or constant now keeps its local name with an explicit `as` alias, so short references in the file keep resolving. Before, `use Less_Parser;` became `use Vendor_Build_Less_Parser;`, which bound a different name and failed only at runtime.
- The verification scan ignores class-like declarations inside comments, so a comment such as `/* class Foo */` no longer fails the build as "declared but not loadable".

## 0.3.1 - 2026-12-06

### Changed

- Requires PHP 8.2 or newer, down from 8.3. The build and the configuration are unchanged; the source already parsed as 8.2 and no 8.3-only syntax is used. Scoper is a development dependency, so a project on PHP 8.2 can now install and run it.
- The README requirements and the install example now show PHP 8.2.
- CI runs the suite on PHP 8.2, 8.3 and 8.4 on Ubuntu and Windows.
- Development: PHPUnit 11.5 instead of PHPUnit 12, with `phpunit.xml.dist` on the 11.5 schema.

## 0.3.0 - 2026-10-21

### Added

- The staged tree is copied to `<artifacts>/snapshot` before removals, and the shipped tree is verified against that snapshot: every file must match the rewrite recorded for it.
- A reference in the shipped tree to a class or function that only a `require-dev` package provides now fails the build, because `composer install --no-dev` would not ship it. String literals are scanned too, but only for declared dev-only symbols, so a namespace-shaped hook name does not fail the build.
- Warnings are printed under the phase that raised them instead of in a separate block.
- The completed build prints the snapshot path.

### Changed

- **Breaking:** `verify.probes` (one PHP file returning a map of package name to probe callable) and `verify.own` are replaced by `verify`, a map of package name to a static probe file that returns a string. Probes are no longer callables and receive no `$config`; a probe that reads it fails on the undefined variable. Migrate each probe to a self-contained script with the scoped names hardcoded.
- A warning raised by code a probe happens to load no longer fails the probe.

## 0.2.0 - 2026-10-19

### Changed

- **Breaking:** every setting must live under `extra.scoper`. `extra.build` is no longer read or merged underneath it.
- **Breaking:** the shipped version is read from the WordPress `Version` header of `release.plugin_file`, replacing the `release.version` object. The `file`, `constant` and `header` keys and custom header names are gone; a file without a `Version` header fails the release. The archive is named `<name>-<version>.zip`, with no version suffix when neither `plugin_file` nor a composer `version` is available.

## 0.1.0 - 2026-10-19

Initial release.

### Added

- A Composer plugin and a standalone `bin/scoper` binary, with `--release`, `--no-assets`, `--stream`, `--working-dir`, `--no-ansi`, `-v` and `-q`.
- The build pipeline: production dependencies installed from the project lock file, configured source staged, the `remove` policy applied, namespaces and global symbols scoped by splicing only the name byte ranges (files are never reprinted), a classmap autoloader generated from Composer's installation metadata, and the tree verified in a clean PHP process.
- `ignore`, `remove` and `override` policies with `package`, `string`, `namespace`, `path` and `global` entry types, glob matching, package qualifiers and a `reason` on every entry.
- Namespace prefixes and the `screaming_snake`, `snake_pascal`, `snake_case`, `pascal` and `camel` global styles.
- Asset commands with a `dist` freshness check (`assets.command`, `assets.sources`, `assets.check`).
- Release zips in `releases/<name>-<version>.zip`, guarded by a clean-tree check that `SCOPER_ALLOW_DIRTY=1` overrides.
- Progress bars and spinners on a TTY, suppressed in CI, with `-q` and `--no-ansi`.
- PHP 8.3 or newer.
