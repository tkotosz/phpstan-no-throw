# tkotosz/phpstan-no-throw

A PHPStan extension (`extension.neon`, `src/`): code declaring it throws nothing (`@throws void`,
`#[NoThrow]` or a listed attribute) checked, and `DeclaredThrows<'param', T>`. At run time it
needs PHPStan and `thecodingmachine/safe` (PHP's functions that fail by returning `false`,
called as their `Safe\` versions). It follows the package skeleton
(`php-packages-project/php-package-skeleton`).

- Install: `composer install` (`composer.lock` is not committed: CI resolves the dependencies
  fresh, highest and lowest). `tkotosz/no-throw` comes from Packagist, for the tests only.
- Tests: `vendor/bin/phpunit`: the checks (`RuleTestCase`) and `DeclaredThrows`
  (`TypeInferenceTestCase`), PHPStan running in the tests' process (`phpunit.xml.dist` gives it
  512M); `tests/data/` holds the fixtures, which PHPStan's own run leaves out.
- Static analysis: `vendor/bin/phpstan analyse` (level max, `src/` and `tests/`; with the
  deprecation rules, the PHPUnit extension, the strict rules with `?:` allowed, and
  thecodingmachine/safe's rule).
- Code style: `vendor/bin/phpcs` (PSR-12, and classes imported with `use`, root-namespace ones too),
  `vendor/bin/phpcbf` fixes what it reports; long lines are wrapped by hand.
- Mutation testing: `infection` (CI: PHP 8.4 with pcov); at least the share of covered mutants set
  in `infection.json5` must be caught. In CI a pull request mutates only the lines it changes
  (`--git-diff-lines --git-diff-base=origin/main --ignore-msi-with-no-mutations`, the same locally
  on a branch); a push to `main` and the weekly run mutate all of `src/`, and an escaped mutant
  found there is fixed in a pull request of its own.
- CI (`.github/workflows/ci.yml`): its job names are the required checks of the "CI must pass"
  ruleset; renaming a job or changing the matrix means updating the ruleset. Dependabot watches
  the GitHub Actions and, weekly, new major versions of the dependencies.
