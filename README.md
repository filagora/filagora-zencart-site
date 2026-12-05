# Filagora Zen Cart site

The Zen Cart support site, built on the [Filagora](https://github.com/filagora) packages and the [Zen Cart profile](https://github.com/filagora/filagora-zencart). A Laravel 13 / Filament 5 application, MIT licensed.

This repository holds the application (host code, tests and the local environment) and its deploy machinery: `scripts/deploy/` and the `Deploy` workflow, which runs only by hand. Nothing in it names a real server. See the [deployment guide](docs/deployment.md).

It runs the live support site. It grew from the generic [`filagora-demo`](https://github.com/filagora/filagora-demo) (a demo that knows nothing of this site) and from the previous support site's application code, brought across one slice at a time as the packages replaced it. Plans are kept in the maintainers' private planning repository.

## Run it locally (DDEV)

```bash
ddev start
ddev composer install
cp .env.example .env
ddev exec php artisan key:generate
ddev exec php artisan migrate --seed
ddev exec php artisan test
```

Open <https://filagora-zencart-site.ddev.site/> for the site and <https://filagora-zencart-site.ddev.site/dashboard> for the staff dashboard, and sign in as `admin` / `password` (public, local only: the seeder refuses to run in any other environment).

## Documentation

The guides are published with the rest of the Filagora documentation at <https://filagora.github.io/filagora-docs/docs/site/>, and live in [`docs/`](docs/):

- [About the site](docs/overview.md): what it is, local and production, tests and CI.
- [Rules for working on the site](docs/rules.md): no migrations of its own, no secrets or host details, and keep production's key and session settings.
- [Run the site locally](docs/run-locally.md)
- [Develop the packages alongside the site](docs/develop-packages-alongside.md)
- [Deploying the site](docs/deployment.md)

## Contributing and licence

Issues and pull requests are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). MIT licensed, see [LICENSE](LICENSE). "Zen Cart" and its logos are trademarks of Zen Ventures, LLC; the third-party logos under `public/images` (PayPal, Authorize.net, DigitalOcean and others) belong to their owners and are shown for identification only.
