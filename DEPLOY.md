# Deploying GreenBluePEF

This repository is open source and **is not deployed by its maintainers**. Anyone can run their own instance.

## Docker (recommended)

1. `cp .env.docker.example .env.docker` and set at least: `APP_SECRET` (random), `MARIADB_PASSWORD`,
   `MARIADB_ROOT_PASSWORD`, `DATABASE_URL` (same password), `APP_URL`, `MAILER_DSN`, `MAILER_FROM`.
2. Set `GREENBLUEPEF_SEED_DEMO=0`.
3. `docker compose up -d --build`. The entrypoint runs migrations, imports reference data, imports the open
   factors **only into an empty dataset** (admin edits are kept), and creates the questionnaire set-up.
4. `make admin EMAIL=you@example.org`.
5. Put a reverse proxy with HTTPS in front of port 8080. Back up the `database` and `uploads` volumes.
6. Replace `templates/page/privacy.html.twig` with your organisation's privacy notice.

## Shared hosting (PHP 8.2+, MariaDB)

Upload the code, run `composer install --no-dev --optimize-autoloader`, point the web root to `public/`, create
`.env.local` with `APP_ENV=prod` and the values above, then run the same console commands as the Docker entrypoint
(`docker/entrypoint.sh`).

## Updating

`git pull`, then `docker compose up -d --build` (migrations run automatically). New factor files are not imported
over an existing dataset: import them into a new dataset code and switch `EMISSION_DATASET_CODE`.
