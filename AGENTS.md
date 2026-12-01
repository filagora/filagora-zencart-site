# AGENTS

Guidance for AI coding agents working in `filagora-zencart-site`. `CLAUDE.md` imports this file; edit here.

## What this is

The Zen Cart support site: a Laravel 13 / Filament 5 application built on the public Filagora packages and the Zen Cart profile. **This repository is public** (MIT), so it must never hold a secret, real personal data, or a host-specific detail: every server name, address and path comes from the deploy environment's secrets.

It runs the live support site, on the database it took over from the previous application, which is retired. It started with the generic `filagora-demo`'s shape and took in that application's code slice by slice, deleting each piece the packages replaced; what no package covers is host code here. Current state, open work and decisions are kept in the maintainers' private planning repository (`filagora-plan.md`, "Resume here").

## Rules

- **Production's database is the truth, and the site has no migrations.** Every table belongs to a package or to the profile (`filagora-zencart`, `database/migrations/site`), and `filagora:adopt` compares them all with the live tables. A new table or column goes in the package that owns the table (a column on a CMS page table goes in `filagora-cms`), or in the profile when only this site uses it, with its snapshot; `database/migrations` here stays empty. Never rename or reshape a production table to tidy it.
- **Deploy machinery lives here, host details do not.** `scripts/deploy/`, the manual-only `Deploy` workflow and `docs/deployment.md` are in this repository (decision 2026-11-01: no separate deploy repository). Nginx, fail2ban, nftables, Cloudflare and runbooks with real names stay private. **A deploy changes the live site**, so run one only when asked to ship; the guards against deploying to the wrong host are in `docs/deployment.md`.
- **Nothing in a deploy may change the dashboard's behaviour.** Behaviour comes from a release plus the host's `.env`; keep application code and config in the application, not in the deploy scripts or the host's setup.
- **The generic demo must stay free of this site.** Do not copy anything site-specific back into `filagora-demo` or the packages; Zen Cart specifics belong in the profile (`filagora-zencart`) behind a package contract, or here.
- **Do not change `APP_KEY` or the session and cookie settings**, and use production's wherever its data is used: signed links, encrypted two-factor secrets and sessions depend on them.
- **Never commit** `.env`, `auth.json`, a token, a database dump or sanitised data.
- Every behaviour change ships with tests; a bug fix with a regression test that fails first.

## Commands

Run everything through DDEV (`ddev start` once). See the README for local setup.

```bash
ddev composer install
ddev exec php artisan migrate --seed
ddev exec php artisan test
ddev exec vendor/bin/pint        # fixes; `--test` only checks
```

Tests always run against MariaDB (database `testing`), never SQLite.
