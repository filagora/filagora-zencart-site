---
title: Develop the packages alongside the site
weight: 4
description: Link local checkouts of the Filagora packages into the site so a package change shows up without a release.
doc_type: how-to
---

You change a package and see the result in the site before a maintainer has released it, by using local checkouts instead of the Packagist versions.

## Before you start

- DDEV installed, and a shell that runs bash scripts: Linux, macOS or WSL2 on Windows. The scripts stick to the bash 3.2 that macOS ships. Native PowerShell and cmd cannot run them.
- A [local site](/docs/site/run-locally/) that already works.

## Steps

1. Clone every package next to the site, so each sits at `../filagora-<name>`. The packages are `core`, `entitlements`, `forums`, `logs`, `cms`, `compliance`, `messages`, `search`, `push`, `memberships`, `notifications`, `plugins`, `plugins-security`, `newsletters` and `zencart`. `bin/dev-link` stops and names any that is missing. The other Filagora packages the site requires stay on their released versions.
2. Link them:

   ```bash
   bin/dev-link
   ```

   It restarts DDEV, adds a path repository for each checkout to `composer.json`, and installs them as symlinks, so `vendor/filagora/*` points at your clones. Edit a package and reload the site.
3. Commit the package changes in the package's own repository, not in the site. Maintainers release packages, so don't tag a release yourself. The site only sees a package's changes once a maintainer has released them and raised the constraint in `composer.json`.
4. Unlink before you commit anything in the site:

   ```bash
   bin/dev-unlink
   ```

   It discards every uncommitted change to `composer.json` and `composer.lock` and reinstalls the Packagist versions. Make dependency changes after unlinking, not while linked, and never commit those two files while linked.

## Check it worked

`vendor/filagora/*` is a symlink to your clones while linked, and a normal folder after `bin/dev-unlink`.

`bin/dev-link` gives each checkout a fake version taken from its newest git tag, so `v0.6.9` becomes `0.6.x-dev` and the packages' own `^0.x` constraints still resolve. If it reports that a package has no version tag, run `git fetch --tags` in that checkout.

## Related

- [Rules for working on the site](/docs/site/rules/)
