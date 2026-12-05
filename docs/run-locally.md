---
title: Run the site locally
weight: 3
description: Start the site and its staff dashboard on your own machine with DDEV, seeded with local-only data.
doc_type: how-to
---

You end up with the site and the staff dashboard running locally, and the test suite passing.

## Before you start

- [DDEV](https://ddev.readthedocs.io) installed.
- A clone of the site repository.

## Steps

1. Start DDEV and install the dependencies:

   ```bash
   ddev start
   ddev composer install
   ```

2. Create the environment file and an application key:

   ```bash
   cp .env.example .env
   ddev exec php artisan key:generate
   ```

3. Create the tables and seed them:

   ```bash
   ddev exec php artisan migrate --seed
   ```

4. Run the tests:

   ```bash
   ddev exec php artisan test
   ```

## Check it worked

Open <https://filagora-zencart-site.ddev.site/> for the site and <https://filagora-zencart-site.ddev.site/dashboard> for the staff dashboard. Sign in as `admin` with the password `password`. These credentials are public and work only locally, because the seeder refuses to run in any other environment.

## Related

- [Develop the packages alongside the site](/docs/site/develop-packages-alongside/)
- [Rules for working on the site](/docs/site/rules/)
