# Contributing to particle-academy/fancy-mlm (PHP)

Notes for anyone, human or agent, working ON this package's code. How to USE the
package is in [AGENTS.md](./AGENTS.md); what it is, is in [README.md](./README.md).
`CLAUDE.md` is a symlink to this file, so Claude Code reads these notes when it
works in this repo.

## Testing

```bash
composer install
composer test        # pest
```

- Tests live in `tests/` (Pest).
- **The core requires zero framework.** `require` is PHP only; Laravel code
  (`FancyMlm\Laravel\`) is an optional bridge, with `illuminate/support` only
  suggested.
- **Parity with Node.** Both packages run the `mlm/*` suites of
  [`fancy-conformance`](https://github.com/Particle-Academy/fancy-conformance)
  from the installed dev dependency (`tests/ConformanceTest.php`): plans and
  rewards, attribution, and sponsor correction. A behaviour change lands there
  first. Move `PINNED_SUITE_VERSION` and the range in `composer.json` together.
  The rewards goldens are captured from this package, so after changing the engine
  on purpose, regenerate them there with `scripts/build-mlm-cases.php`.
- SQLite is what the suite runs. The MySQL/MariaDB sponsor triggers are not run
  by it.

## Changelog

Update `CHANGELOG.md` (`## [Unreleased]`) in the same commit as the change.
