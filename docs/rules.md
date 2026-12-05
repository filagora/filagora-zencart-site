---
title: Rules for working on the site
weight: 2
description: The three rules that protect production data, and why the site has no migrations of its own.
doc_type: concept
---

Three rules matter more than the rest, because the site runs on a database it took over from the previous application.

## The site has no migrations

Every table belongs to a package or to the profile, so `filagora:adopt` can compare it with production's.

- A new table or column goes in the package that owns the table. A column on a CMS page table goes in `filagora-cms`.
- When only this site uses it, it goes in `filagora-zencart` (`database/migrations/site`), with its snapshot.
- The `database/migrations` folder in this repository stays empty.

## No secrets, real data or host details

CI installs everything from public repositories, and this repository is public. Never commit a secret, real personal data or the name of a server.

## Keep production's key and session settings

Do not change `APP_KEY`, the session driver or the cookie settings. Use production's values in every environment that uses its data, so signed links, encrypted two-factor secrets and sessions keep working.

## Related

- [About the site](/docs/site/overview/)
- [Deploying the site](/docs/site/deployment/)
