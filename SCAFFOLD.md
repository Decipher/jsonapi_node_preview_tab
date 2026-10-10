# Scaffold differences

The development tooling in this repository comes from
[Eddy](https://github.com/drevops/eddy) 5.3.0, with
`drevops/eddy-tooling` 1.2.0. None of it is needed to contribute: a Drupal.org merge request is
enough. None of it is in a release either, because `.gitattributes` marks
it `export-ignore`.

This file lists every place where the repository differs from the scaffold's
own output, and why. Read it before you update the scaffold. The Eddy update
skill merges a release three ways, so it keeps most of these changes, but
check each one is still there afterwards.

## Init answers

To reproduce the starting point, run `php install.php` from the Eddy release
with these answers:

| Prompt | Answer |
| --- | --- |
| Name | `JSON:API Node Preview Tab` |
| Machine name | `jsonapi_node_preview_tab` |
| Type | `module` |
| Drupal versions | `10,11,12` |
| Command wrapper | `ahoy,makefile` |
| Tools | `phpcs,phpstan,rector,cspell,phpunit,renovate` |
| Examples | `false` |
| Dev container | `false` |
| GitHub repository | `Decipher/jsonapi_node_preview_tab` |
| Branches | `'*.x'` |

Run `php install.php --help` first. A prompt with no matching environment
variable waits for input that never comes.

The module has no JavaScript, CSS or Twig files yet, so `eslint`, `stylelint`,
`jest` and `twigcs` are left out. Add them back from the same scaffold release
when the module gets front-end assets.

`functional_javascript` is left out, because there are no JavaScript tests.
Eddy 5 adds the Mink packages that the functional tests need with `phpunit`.

## Files that belong to the module

The scaffold does not own these files. Restore them from git after an update:

- `src/`, `tests/`
- `composer.json`, `jsonapi_node_preview_tab.*.yml`,
  `jsonapi_node_preview_tab.module`
- `README.md`
- `.gitlab-ci.yml` and `phpunit.gitlab-ci.xml`
- `SCAFFOLD.md` and `.skip_npm_build`

Delete what the scaffold adds as examples: `config/`, `css/`, `js/`,
`logo.png`, `src/Form/`, `src/JsonapiNodePreviewTabService.php`, the example
tests, and the example `.install`, `.libraries.yml`, `.links.menu.yml` and
`.services.yml` files.

## Changes to scaffold files

### `.github/workflows/`

- `test.yml` and `draft-release-notes.yml` run on `'*.x'`, not `1.x`. The
  pattern matches every release branch, so nothing needs changing when a new
  branch is cut.
- `deploy.yml` is removed. Drupal.org is the canonical repository, so nothing
  is mirrored to it from GitHub.

### `phpcs.xml`

DrupalCI finds `phpcs.xml` in the repository root and uses it. It does not
install `composer.dev.json`, so:

- The `DrevOps` and `PHPCompatibility` rules and the `testVersion` setting
  are removed. Those standards are not installed on Drupal.org.

### `phpstan.neon`

- `*rector.php` is excluded. DrupalCI analyses the module without the Rector
  classes that file imports. There is no leading `*/`, because DrupalCI runs
  from the module root, where the file has no directory prefix.
- A new `ignoreErrors` entry covers `drupalCreateUser()`, which returns
  `User|false` on Drupal 10 and `UserInterface` on Drupal 11. The tests narrow
  the type for Drupal 10, which Drupal 11 reports as redundant.
- The `ignoreErrors` entry for missing iterable value types and return types
  is removed. The hooks and the controller declare their types instead.
- Another entry covers `Drupal\Core\Hook\Attribute\Hook`, which Drupal 10 does
  not have. The `#[LegacyHook]` functions in the `.module` file run there instead.

### `rector.php`

Rector's file cache and its PHPStan container cache get a directory each.
Eddy shares one, and `--clear-cache` then deletes the container with the
file cache, so Rector fails to write the container file.

### `renovate.json`

`automerge` is `false`. A bot must never merge into a release branch.

### `.cspell.json`

Adds `Clutz` and `mandclu`, from the maintainer list in `README.md`. The same
words are in `_CSPELL_WORDS` in `.gitlab-ci.yml`, for Drupal.org's spelling job.

### `package.json` and `package-lock.json`

- The description is the module's, not the generated placeholder.
- The `is-positive` dependency is removed. The scaffold adds it as a sample,
  and this module does not use it.
- The `build` script is removed, and `.skip_npm_build` turns off the npm build
  step. The module has no front-end assets to build. `npm run lint-spell`
  still works.

Regenerate the lock file with `npm install --package-lock-only` after you edit
`package.json`.

### `AGENTS.md`

The CI section names GitHub Actions and DrupalCI, and drops the deployment
lines. The PHPCS line names only the standards that `phpcs.xml` enables.

### `CONTRIBUTING.md`

- The tool list states the PHP 8.3 minimum. `drevops/eddy-tooling` needs it.
- The PHPCS line names only the standards that `phpcs.xml` enables.
- The Drupal 12 build examples are kept, since the module supports Drupal 12.

### `.gitattributes`

Adds `SCAFFOLD.md`, `.gitlab-ci.yml` and `phpunit.gitlab-ci.xml` to the
`export-ignore` list. Drupal.org packages don't need the CI config.
