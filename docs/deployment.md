---
title: Deploying the site
weight: 10
description: How a release reaches a server with the manual Deploy workflow, and the guards against deploying to the wrong host.
doc_type: reference
---

How a release reaches a server. Nothing here names a real host: every server detail is a secret of the
GitHub `production` environment, so the same files serve any install of this site, and are a worked example
for anyone building a site on the Filagora packages (which are ordinary Composer libraries; the steps they add
to any Laravel deploy are listed at the end).

## Layout on the server

    <DEPLOY_PATH>/
      releases/<release-id>/   one directory per deploy, built by the workflow
      shared/.env              the environment file, outside every release
      shared/storage/          uploads, logs, cache, sessions; linked into each release
      shared/build/            built front-end assets, linked into each release
      current -> releases/...  the live release (a symlink, switched atomically)

Nginx serves `<DEPLOY_PATH>/current/public`. When this site takes over from another application, the two can
run side by side on the same host and database, each with its own `DEPLOY_PATH` and PHP-FPM pool, and traffic
moves by changing which one nginx serves. Going back is switching back; the database needs no undoing.

## The workflow

`.github/workflows/deploy.yml` runs **only by hand** (`workflow_dispatch`) and only from `master`. It never runs
on a pull request or a push, because this repository is public and a deploy runs on the server.

- **Package** builds on GitHub's runner (production Composer install, `npm run build`), writes
  `bootstrap/release.json`, and uploads a tarball with a checksum. The artifact is deleted again by a separate
  `cleanup-artifact` job, since an expired artifact keeps its storage until it is deleted.
- **Deploy** runs on a self-hosted runner on the server, in the `production` environment (set required
  reviewers on it), and calls `scripts/deploy/release_deploy.sh`.
- **Rollback** (`action: rollback`, `release_id: <directory name>`) calls `scripts/deploy/rollback_release.sh`.
  It rebuilds the release's caches from the current `shared/.env` before switching to it, and switches nothing if
  they cannot be built. The automatic rollback after a failed smoke check does the same.

The deploy job needs a self-hosted runner because it changes the machine it runs on (it extracts into
`DEPLOY_PATH`, repairs permissions, and reloads PHP-FPM and the web server), and GitHub's own runners cannot do
that. Set one up once, as below.

### Secrets (environment `production`)

Everything that describes the host is a **secret**. This repository's run logs are public and print each step's
environment; Actions masks secrets there, and nothing else. Never move one of these to a variable.

| Secret | Default | Meaning |
| --- | --- | --- |
| `DEPLOY_PATH` | none, required | the directory above |
| `DEPLOY_SHARED_ENV_PATH` | `<DEPLOY_PATH>/shared/.env` | the environment file |
| `DEPLOY_SCHEDULER_SERVICE` | empty | systemd unit running `schedule:work`; restarted if set |
| `DEPLOY_NIGHTWATCH_SERVICE` | empty | systemd unit running `nightwatch:agent`; restarted if set |
| `DEPLOY_PRIVILEGED_HELPER` | empty | path of the root-owned helper the deploy user may run with sudo (see *One-time setup*); empty uses `chgrp`, `find`, `setfacl` and `rm` directly |
| `DEPLOY_QUEUE_WORKER_SERVICES` | empty | comma-separated units; must be active after the deploy |
| `DEPLOY_EXPECTED_HOSTNAME` | empty | refuse to run unless `hostname` equals this |
| `DEPLOY_FORBIDDEN_ADDRESSES` | empty | comma-separated addresses; refuse to run if the host has any of them (a copy of production keeps its hostname, so use this to keep it from deploying to the real host) |
| `DEPLOY_SMOKE_URLS` | empty | comma-separated URLs (for example `https://<host>/up`) that must answer below 400 after the switch; empty skips the check |
| `DEPLOY_SMOKE_RESOLVE` | empty | curl `--resolve` value (`<host>:443:127.0.0.1`) so the check reaches the origin, not the CDN |

### Variables (environment `production`)

Settings that say nothing about the host.

| Variable | Default | Meaning |
| --- | --- | --- |
| `DEPLOY_EXPECTED_APP_ENV` | `production` | refuse to deploy if the file's `APP_ENV` differs (`any` to skip) |
| `DEPLOY_PHP_FPM_SERVICE` | `php8.4-fpm` | reloaded after the switch |
| `DEPLOY_WEB_SERVICE` | `nginx` | reloaded after the switch |
| `DEPLOY_WEB_GROUP` | `www-data` | group that can write storage (kept private: no access for anyone else) and read the bootstrap cache, which only the deploy user may write |
| `DEPLOY_KEEP_RELEASES` | `5` | releases kept after a deploy |
| `DEPLOY_SEARCH_REINDEX_ARGS` | `--sync-settings` | arguments for `filagora:search:reindex` |
| `DEPLOY_ENV_CHECK` | `warn` | `site:check-env` on the shared `.env` before the switch: `off` skips it, `warn` prints what needs attention, `strict` fails the deploy on it |

If a smoke check fails, the deploy makes the previous release current again (the same steps as
`rollback_release.sh`), exits non-zero, and prunes nothing. Only code is rolled back: migrations that already ran
stay. A migration in a release must therefore work with the previous release's code: add a column or table in one
release, and remove the old one in a later release.

Package updates arrive as Dependabot pull requests (`.github/dependabot.yml`) that change `composer.lock`. Merging
one changes no live code: deploying is still the manual `Deploy` run.

Two inputs are chosen per run: `run_adopt` and `run_search_reindex`.

## One-time setup

1. **The runner.** In the repository's *Settings, Actions, Runners* add a self-hosted runner on the server and
   give it the label `filagora-production`. Install it as a service under the **deploy user** (a user that can
   write `DEPLOY_PATH`), not root. Register it for this repository alone, never for an organisation-wide group.
   Because the repository is public, also keep *Settings, Actions, General, Fork pull request workflows* on
   "Require approval for all external contributors", leave the runner's labels off any workflow that runs on a
   pull request (none does), and install [the runner guard](#the-runner-guard) before the runner takes a job.
2. **Passwordless sudo for the deploy user**, limited to the helper and the service commands. Do not allow
   `chgrp`, `find`, `setfacl` or `rm` themselves: `find -exec` is a root shell, and `rm -rf <dir>/*` in sudoers
   matches `../` too, so each is a way to run or delete anything as root. Install the helper
   [`scripts/deploy/host/filagora-deploy-helper`](https://github.com/filagora/filagora-zencart-site/blob/master/scripts/deploy/host/filagora-deploy-helper) once, by hand, as root
   (not from a release, which the deploy user can change), and give it its two settings:

       sudo install -o root -g root -m 0755 scripts/deploy/host/filagora-deploy-helper /usr/local/sbin/filagora-deploy-helper
       printf 'DEPLOY_PATH=<DEPLOY_PATH>\nDEPLOY_WEB_GROUP=<web group>\n' | sudo tee /etc/filagora-deploy.conf
       sudo chown root:root /etc/filagora-deploy.conf && sudo chmod 0644 /etc/filagora-deploy.conf

   Set the secret `DEPLOY_PRIVILEGED_HELPER` to `/usr/local/sbin/filagora-deploy-helper`. The helper sets modes and
   the web group on `shared/storage` and a release's `bootstrap/cache`, `public/js` and `public/css`, and prunes an
   old release, and nothing else: it refuses other paths, symlinks and the current release. Then the sudoers entry is
   only that program and the service commands (`systemctl reload` of the PHP-FPM and web services, `restart` of the
   scheduler and Nightwatch units, if set). Without the secret the scripts fall back to the older direct commands, so
   switch the secret on, deploy once, and only then remove the old sudoers rules. The script stops with a clear
   message if `sudo -n` is refused.
3. **The `production` environment.** In *Settings, Environments* create `production`, add required reviewers (so
   a deploy waits for a second person's approval; without them one stolen token can ship code), restrict it to the `master` branch, and set the secrets and variables in the tables above.
4. **The server.** Create `DEPLOY_PATH/shared/.env` (see below), the PHP-FPM pool and the nginx server block that
   serves `DEPLOY_PATH/current/public`, and the systemd units for the scheduler and queue workers if you use them.
5. **Protect `master`** (required reviews and status checks), since a deploy runs whatever is on it.

### The runner guard

A workflow's own conditions are part of the workflow, so the runner host checks each job as well.
`scripts/runner/job_started_guard.sh` is a job-started hook: it lets through the `Deploy` workflow started by
hand from `master`, and ends the job for anything else by killing the runner's worker process. A refused job
fails with a runner crash message.

From a checkout of `master`, install a copy that only root can change, so a job cannot rewrite it:

```bash
sudo install -D -o root -g root -m 0755 scripts/runner/job_started_guard.sh /usr/local/lib/actions-runner-guard/job_started_guard.sh
```

Point the runner's service at it. `systemctl list-units 'actions.runner.*'` names the unit, and
`sudo systemctl edit <unit>` takes:

```ini
[Service]
Environment=ACTIONS_RUNNER_HOOK_JOB_STARTED=/usr/local/lib/actions-runner-guard/job_started_guard.sh
```

Restart the unit while no job is running. The `.env` file in the runner's own directory must not set the same
variable.

To check it:

- This must end with `exit 137`: the guard killed the stand-in for the worker. Run it exactly as written,
  because the guard kills its parent, so running the script straight from your shell ends your session.

  ```bash
  bash -c 'bash /usr/local/lib/actions-runner-guard/job_started_guard.sh; echo NOT REFUSED'; echo "exit $?"
  ```

- The log of the next `Deploy` run must show a "Set up runner" step saying a job started hook has been
  configured by the self-hosted runner administrator.

If the file is missing or the runner cannot read it, jobs are **not** protected: the hook step fails, but steps
that ask to run `always()` still do. Check both points again after moving or reinstalling the runner. The host
keeps its own copy, so a change to the script takes effect only when it is installed again.

## What a deploy does, in order

Extract and checksum, link `.env`, `storage` and the built assets, publish the Filament and Livewire assets,
then (when `run_adopt` is set) `filagora:adopt --dry-run` followed by `filagora:adopt`, then `migrate --force`,
`filagora:doctor`, the config/route/view/event caches, the forums and plugins cache warmers, `about`, the
symlink switch, `queue:restart`, the optional search reindex, `optimize`, **reload PHP-FPM and the web server,
wait, and only then prune old releases**. That last order matters: workers hold the old release's files open
and autoload lazily, so pruning first turns in-flight requests into fatals that never reach the logs.

Adoption is a separate step on purpose. `filagora:adopt` records that the packages' tables already exist (it
changes nothing else); it is for the first deploy onto the live database, not something `migrate` does. Its
dry run fails the deploy on anything it would not adopt.

## How a package change reaches a site

The packages are never deployed. Only this repository is: a package change reaches a running site as a new
version in `composer.lock`, shipped by a manual deploy.

1. **Package repository:** a change merges to `master` after its own CI. Nothing live changes.
2. **Release:** a `v*` tag runs the shared `release.yml`, which creates the GitHub release from the changelog
   and, when the release adds or changes migrations, puts a **Database migrations** section at the top of the
   notes. Packagist indexes the tag.
3. **This repository:** Dependabot (`.github/dependabot.yml`) opens one pull request that raises the
   constraints of the `filagora/*` packages and updates `composer.lock`. The release notes, migrations flag
   included, are quoted in it. CI runs the tests against the locked versions, which is the only place
   cross-package breakage shows up. Merging it changes no live code.
4. **Deploy:** someone runs the `Deploy` workflow by hand from `master`; the `production` environment gates it
   and the self-hosted runner on the target host does the work (see "What a deploy does").
5. **After the switch:** the smoke check runs if `DEPLOY_SMOKE_URLS` is set, and a failure makes the previous
   release current again.

### What stops a deploy reaching the wrong host

Several independent guards, because a copy of a live host looks like the live host:

- The deploy job runs only on a runner registered for this repository, with the `filagora-production` label. A
  host without one cannot be deployed to.
- `DEPLOY_EXPECTED_APP_ENV` makes the script refuse unless the shared `.env` has that `APP_ENV`. A test or
  staging host sets `staging`, so a live host's `.env` fails the check.
- `DEPLOY_FORBIDDEN_ADDRESSES` refuses a machine that has one of the listed addresses. Use it on a copy of a
  live host, which keeps its hostname, so `DEPLOY_EXPECTED_HOSTNAME` cannot tell the two apart.
- The environment's branch policy allows `master` only, and it should require reviewers.

### Migrations and rollback

A rollback makes the previous release's code current; it does not undo migrations. A release's migrations must
therefore work with the previous release's code: add in one release, remove in a later one. The rule and a
checklist are in the `filagora-shared` repository, `docs/migration-safety.md`.

### Before pointing the checks at a host

Leave `DEPLOY_SMOKE_URLS` unset until something answers at the URL: the check would fail and roll back a
healthy deploy. Switch `DEPLOY_ENV_CHECK` from `warn` to `strict` once the shared `.env` has no flagged keys.

## The environment file

Create `shared/.env` before the first deploy. Besides the usual database, mail and cache settings it needs:

- **An `APP_KEY` that does not change.** When taking over from another site, use its key, session driver,
  cookie name and domain: signed links, encrypted two-factor secrets and signed-in sessions survive only if
  these match.
- `FILAGORA_SEARCH_ENGINE` (`database` or `meilisearch`, with `MEILISEARCH_HOST` and `MEILISEARCH_KEY`).
- The browser push keys (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`). Keep them, and take over a
  replaced site's, or every existing browser subscription stops working. The service worker `/sw.js` must be
  served as a file (`location = /sw.js { try_files $uri =404; }`), not through Laravel.
- Payments and webhooks: `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_BASE_URL`, and
  the mail providers' webhook signing keys.
- The version-check cache sync: `PLUGIN_CACHE_SYNC_BASE_URL`, `PLUGIN_CACHE_SYNC_AUTH_TOKEN`,
  `PLUGIN_CACHE_SYNC_ENABLED` (leave it off until you switch it on, [as below](#switching-on-the-version-check-cache-sync)).

## Release scanning on the host

Every uploaded plugin release is scanned by a queued job (`filagora-plugins-security`). The analyzers differ in
what the host must provide:

| Analyzer | Needs | Switch |
| --- | --- | --- |
| `static_php` | nothing | on by default |
| `clamav` | `clamscan` or `clamdscan` | `FILAGORA_PLUGINS_SECURITY_CLAMAV_ENABLED`, `..._CLAMAV_BINARY` |
| `semgrep` | the `semgrep` binary | `FILAGORA_PLUGINS_SECURITY_SEMGREP_ENABLED`, `..._SEMGREP_BINARY` |

An analyzer that is off, or whose binary cannot be run, is recorded as `skipped` and the scan still completes, so a
wrong setting is silent. After changing one, scan a release by hand and read its analyzer line: it must say
`completed` with a version, not `skipped - unavailable`.

- **Run as the worker's user.** Check the binary as the user the queue worker runs as, with an empty environment
  (`sudo -u <worker user> env -i <binary> --version`), not as yourself.
- **Semgrep writes to `$HOME`.** It creates `~/.semgrep` at start-up and crashes when the worker's home is not
  writable (a web user's usually is not). Install it in its own virtual environment and point the binary setting at
  a small wrapper that gives it a writable home and a `PATH`:

  ```sh
  #!/bin/sh
  export PATH=/usr/local/bin:/usr/bin:/bin
  export HOME=<a directory the worker user can write>
  export SEMGREP_SEND_METRICS=off
  exec <path to the venv's semgrep> "$@"
  ```

- **Make the change live.** Clear the config cache and restart the queue workers (`queue:restart`); a worker keeps
  its config in memory. Check the loaded values with `php artisan config:show filagora-plugins-security.analyzers.semgrep`.
- **Scan what is already live.** Raise `FILAGORA_PLUGINS_SECURITY_VERSION` when an analyzer or its rules change; the
  scheduled sweep then re-scans active releases, `FILAGORA_PLUGINS_SECURITY_SWEEP_BATCH_SIZE` (default 4) at a time,
  every 30 minutes. `FILAGORA_PLUGINS_SECURITY_SWEEP_ENABLED=false` turns the sweep off.

## Switching on the version-check cache sync

The plugin library pushes each plugin's version-check answer to the cache in front of Zen Cart stores (the
separate cache application) whenever a plugin or one of its releases changes. It is off until
`PLUGIN_CACHE_SYNC_ENABLED` is set. Until it is on, the cache keeps serving what it already holds, so when this
site takes over from another, switch it on as part of that change and send everything once. Needs
`filagora-zencart` 0.14.1 or later.

1. **Keys.** `PLUGIN_CACHE_SYNC_AUTH_TOKEN` must equal the value on the cache application. `PLUGIN_CACHE_SYNC_BASE_URL`
   defaults to the production cache (`config/filagora-zencart.php`). Never switch it on at a test clone: it would
   write to the real cache. Leave `PLUGIN_CACHE_SYNC_ENABLED` off and deploy.
2. **Switch on** (`PLUGIN_CACHE_SYNC_ENABLED=true`) and restart the queue workers so they read it.
3. **Try one plugin.** `php artisan filagora:zencart:push-versioncheck-cache --id=<old library id> --now` prints
   `1 plugin(s) sent`. A wrong token fails the command with a 401 from the cache. Then ask the cache for it as a store
   would and compare with the site's own answer:

       curl -s -A 'Plugin Version Check [<id>] example.com' https://plugins.zen-cart.com/versioncheck/<id>
       curl -s https://www.zen-cart.com/plugincheck/<id>

4. **Send everything**, with one queue worker running the whole time:

       php artisan filagora:zencart:push-versioncheck-cache

   The cache refuses more than 300 writes a minute from one address, and a refused write fails the job into its
   30, 120 and 300 second backoff. The command therefore queues at most 240 a minute (`--per-minute`; 0 for no limit,
   which will exceed it). With a little over two thousand plugins that is about ten minutes.

   The jobs are delayed in steps, so the worker must be a running one (the supervised worker is). A worker started
   with `--stop-when-empty` leaves as soon as the jobs that are due are done and the rest wait. With `--now` the
   command sends in its own process and waits between sends instead; at `--per-minute=0` it stops at the first
   refusal, with the rest unsent, so run it again with the default rate.
5. **Check.** `php artisan queue:failed` should be empty. A failure is a plugin the cache did not take (a 429, a wrong
   token, the cache down); once the cause is gone, send just those: `--id=<id> --id=<id>`.

A rehearsal against a stand-in for the cache (650 plugins) took 178 seconds at the default rate with no refusals, and
at no limit the cache took exactly 300 and then refused.

Run step 4 again after anything that changes the shape of the answer (the stored entries keep their old shape until
that plugin is next saved), and after the cache application's own cache has been emptied. A delete is answered 200
whether or not the cache held the entry, so removing a plugin never fails on that.

## The forum MCP server

`filagora-mcp` lets AI assistants search and read the public forums at `/mcp/forum`, without signing in and seeing only
what a signed-out visitor sees. It is off until `FILAGORA_MCP_ENABLED=true` in `shared/.env`.

- **Switching it on or off** needs the config **and route** caches rebuilt: run the Deploy workflow, or
  `php artisan optimize` in `current`, then `chmod 640 bootstrap/cache/*.php` and reload PHP-FPM.
- **Check it** with `php artisan route:list --path=mcp`, then connect an MCP client to the address.
- A CDN that challenges automated clients has to let that path through, or no assistant can connect.
- Both maintenance switches (the whole frontend, and the forums) take it down with the pages.
- Each address may make 60 requests a minute, 20 of them searches (`FILAGORA_MCP_PER_MINUTE`,
  `FILAGORA_MCP_SEARCHES_PER_MINUTE`). The first read of a long thread page costs about what the page itself does.

## A spam trap script

A trap for address harvesters, such as the script Project Honey Pot issues for your domain, is not part of
this repository: it carries identifiers of your account. To run one:

1. Put the script in a directory outside the releases (under `shared/`, say), readable by the web server and
   PHP-FPM, and not writable by the web server.
2. Give it an exact nginx location of its own, whose `root` is that directory, and pass it no cookie and no
   authorization header. Without the `root`, Debian's `snippets/fastcgi-php.conf` looks for the file under the
   site's document root and answers 404.

        location = /<name>.php {
            root <the script's directory>;
            include snippets/fastcgi-php.conf;
            fastcgi_pass <your PHP-FPM socket>;
            fastcgi_param HTTP_COOKIE "";
            fastcgi_param HTTP_AUTHORIZATION "";
        }

3. Set `SPAM_HONEYPOT_TRAP_URL` to its address and `SPAM_HONEYPOT_TRAP_TEXT` to the link words the service
   suggests, in `shared/.env`, and deploy (or rebuild the config cache). The header, footer and forum index
   then link to it, hidden from visitors.

## For a site built on the packages

Any deploy method works (Forge, Envoyer, a script). The steps the packages add to an ordinary Laravel deploy:

1. `composer install --no-dev`, build the assets, publish `filament:assets` and `livewire:publish --assets`.
2. `php artisan migrate --force` for a new database, or `php artisan filagora:adopt` once for one that already
   holds the packages' tables (see each package's README).
3. `php artisan filagora:doctor` fails if the configuration is wrong; run it before switching traffic.
4. With Meilisearch: `php artisan filagora:search:sync-settings`, then `filagora:search:reindex`.
5. Run the scheduler and at least one queue worker; restart workers on every deploy.
