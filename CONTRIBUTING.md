# Contributing

Thanks for helping. Open an issue to discuss anything large, and send changes as pull requests;
they are squash-merged once CI is green.

## Local setup

See the README: DDEV, `composer install`, `php artisan migrate --seed`, `php artisan test`.

## Expectations

- Every behaviour change ships with tests, and every bug fix with a regression test that fails
  before the fix.
- Run `vendor/bin/pint` before pushing; CI checks it.
- The site has no migrations: a new table or column goes in the package that owns
  the table, or in the Zen Cart profile (`filagora-zencart`) when only this site uses it. The README explains why.
- Do not add private hostnames, IP addresses, personal email addresses, keys or real user data to
  code, docs or test fixtures. CI runs a leak scan; use reserved example domains and the
  documentation IP ranges in tests.
- By submitting a pull request you agree to the [Filagora Contributor License Agreement](public/cla.txt):
  your contribution is licensed under the MIT License, the same as the project.
