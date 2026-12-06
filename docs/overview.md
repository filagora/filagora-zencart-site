---
title: About the site
weight: 1
description: What the Zen Cart support site is, how it relates to the Filagora packages, and how local and production differ.
doc_type: concept
---

The Zen Cart support site is a Laravel 13 and Filament 5 application built on the [Filagora](https://github.com/filagora) packages and the [Zen Cart profile](https://github.com/filagora/filagora-zencart). It is MIT licensed, and it runs the live support site.

## What the repository holds

The repository holds the application (host code, tests and the local environment) and its deploy machinery: `scripts/deploy/` and the `Deploy` workflow, which runs only by hand. Nothing in it names a real server. The [deployment guide](/docs/site/deployment/) explains how a release reaches a server.

The site grew from the generic [`filagora-demo`](https://github.com/filagora/filagora-demo), which knows nothing of this site, and from the previous support site's application code. That code was brought across one slice at a time as the packages replaced it. What no package covers is host code in this repository. Plans are kept in the maintainers' private planning repository.

## Local and production

| | Local | Production |
| --- | --- | --- |
| Where | DDEV | A server described only by the secrets of the GitHub `production` environment |
| Data | Seeders | The production database, adopted with `filagora:adopt` |
| Deployed by | Not applicable | The `Deploy` workflow, run by hand from `master` |

## Tests and CI

The suite is Pest, run on a real MariaDB with `ddev exec php artisan test`. CI runs Pint, the migrations, `filagora:doctor` and the suite. A pull request that changes only documentation (`docs/`, any `.md` file or `LICENSE`) skips the suite; the required check is skipped, not failed, so it still merges. A newer push cancels the older run on the same pull request.

## Related

- [Rules for working on the site](/docs/site/rules/)
- [Run the site locally](/docs/site/run-locally/)
- [Develop the packages alongside the site](/docs/site/develop-packages-alongside/)
- [Deploying the site](/docs/site/deployment/)
