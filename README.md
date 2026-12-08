<p align="center">
  <img src="public/images/logo-long.png" alt="GreenBluePEF" height="80">
</p>

<p align="center">
  <strong>A free, open-source tool to estimate the climate footprint of tourism services and local products.</strong><br>
  Travel, energy, water, waste, equipment and products, per unit or per season, with open emission factors.
</p>

<p align="center">
  <a href="LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/license-MIT-green.svg"></a>
  <a href="DATA_SOURCES.md"><img alt="Open data" src="https://img.shields.io/badge/data-open%20licences-blue.svg"></a>
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg">
  <img alt="Symfony 7.4" src="https://img.shields.io/badge/Symfony-7.4-black.svg">
</p>

---

GreenBluePEF helps small tourism businesses, destinations and researchers estimate the greenhouse-gas emissions
(kg CO2 eq) of a service, such as a diving day, a boat tour or a walking tour, or of a local product. A company
answers short questionnaires (how visitors travel, electricity and water used, waste, equipment, fuel), and the
app multiplies each answer by an **open emission factor** whose source and licence are always shown.

> ⚠️ **Results are estimates** for research, teaching and awareness. They are **not** a certified Product
> Environmental Footprint (PEF) study. See [DATA_SOURCES.md](DATA_SOURCES.md).

## Features

- **Studies per period or per unit** (a whole season, or one visitor / one product unit), with a draft → submitted workflow
- **Questionnaires by category**: travelling (with a map and distances), equipment and gear, service operations
  (boat fuel, tour materials), waste and wastewater, water and energy, products
- **Country-aware factors**: electricity uses the study country's grid; every other factor falls back to a generic value
- **Reports and comparisons**: per-study report (printable), timeline and category comparison across studies
- **Admin back office**: companies, users, regions, services, questions, materials, datasets and emission factors
- **Bring your own data**: import and export emission factors as CSV, keep several datasets, choose the active one
- **Open data only**: UK DESNZ 2025, Ember, IPCC, Our World in Data; illustrative values are clearly labelled
- **Demo data**: AI-generated companies, users and 22 studies (semi-real, not from official datasets), computed by the real calculation code

## Quick start (Docker)

You need [Docker](https://docs.docker.com/get-docker/) with Compose.

```bash
git clone https://github.com/future-site-ai/greenbluepef.git && cd greenbluepef
docker compose up -d --build
```

Open <http://localhost:8080> (emails sent by the app appear at <http://localhost:8025>).

The first start creates the database, imports the reference data and the open emission factors, and the demo data:

| Account | Email | Password |
|---|---|---|
| Administrator | `admin@example.org` | `demo-password` |
| Company user | `user@example.org` | `demo-password` |

`make` lists handy shortcuts (`make logs`, `make admin EMAIL=you@example.org`, `make factors-export`, …).

### Your own instance

1. `cp .env.docker.example .env.docker` and set `APP_SECRET`, the database passwords, `APP_URL` and a real `MAILER_DSN`.
2. Set `GREENBLUEPEF_SEED_DEMO=0` (the demo accounts have a public password).
3. `docker compose up -d --build`, then `make admin EMAIL=you@example.org`.
4. Put HTTPS in front (reverse proxy), and replace the privacy page `templates/page/privacy.html.twig` with your details.

More in [SECURITY.md](SECURITY.md) and [DEPLOY.md](DEPLOY.md).

## Emission factors and your own data

The active dataset is chosen with `EMISSION_DATASET_CODE` (default `OPEN_2025`, from
`data/emission-factors/open-factors-2025.csv`). To use your own values:

- **Admin → Emission factors → Export** to get the CSV template, edit it, then **Import CSV** into a new dataset code; or
- `php bin/console app:factors:import my-factors.csv --dataset=MY_DATA`

Then set `EMISSION_DATASET_CODE=MY_DATA`. A factor with an empty `country_iso2` is generic; add rows with a
country code to override it for that country. The columns and every source are explained in
[DATA_SOURCES.md](DATA_SOURCES.md).

## Development

Requirements: PHP 8.2+ with `intl`, `pdo_mysql`, `pdo_sqlite`; Composer; MariaDB 10.11+ (or the Docker one).
There is **no Node build**: front-end libraries are committed in `public/vendor/` (`tools/update-vendor.sh` updates them).

```bash
composer install
# .env.local (gitignored):
#   APP_SECRET=<random>
#   DATABASE_URL="mysql://user:pass@127.0.0.1:3306/greenbluepef?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
php bin/console doctrine:migrations:migrate -n
php bin/console app:reference:import
php bin/console app:factors:import
php bin/console app:seed --demo
php -S 127.0.0.1:8000 -t public
```

Tests use SQLite and need no services: `php bin/phpunit` (or `make qa` for lint + tests).

### Console commands

| Command | What it does |
|---|---|
| `app:reference:import` | Countries, cities, airports (GeoNames, OurAirports) |
| `app:factors:import [file] [--dataset=CODE] [--if-empty]` | Import emission factors from CSV |
| `app:factors:export [file] [--dataset=CODE]` | Export a dataset as CSV |
| `app:seed [--demo]` | Questionnaire set-up; `--demo` adds fictional companies, users and studies |
| `app:create-admin <email>` | Create an administrator (asks for the password) |

### Project layout

```
src/Service/StudyProcess/     calculations: one persister per form, EmissionFactorResolver
src/Service/EmissionFactorCsv.php   CSV import/export
src/Command/                  console commands above
data/emission-factors/        open factor dataset (CSV)
data/reference/               countries, cities, airports (CSV)
tools/                        scripts that rebuild the data files and public/vendor
templates/                    Twig templates (Tabler UI)
docker/                       Dockerfile, entrypoint, Apache and PHP config
```

## Contributing

Bug reports, new open emission factors, translations and code are welcome. Please read
[CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md). Report security problems
privately (see [SECURITY.md](SECURITY.md)).

## Citing

If you use GreenBluePEF in research, please cite it (see [CITATION.cff](CITATION.cff), or GitHub's
"Cite this repository" button) and the data sources of the factors you used.

> **Note on the demo data:** the demo companies, users, regions, products and studies were **AI-generated**.
> They are semi-real (realistic values, close to real-world cases) but they **do not come from official datasets**
> and do not describe any real business or person. The photos and illustrations in the app are also AI-generated.
> The emission factors are a separate thing: they come from the open sources listed in [DATA_SOURCES.md](DATA_SOURCES.md).

## About the project

GreenBluePEF was built by **[Future Site](https://futuresite.it)** in collaboration with
**[MariTeam Institute](https://mariteaminstitute.gr/)**, for the **[TOURAL project](https://toural-project.eu/)**,
funded by the European Union.

<p>
  <img src="public/images/toural.png" alt="TOURAL project" height="70">
  &nbsp;&nbsp;
  <img src="public/images/eu-funded.png" alt="Funded by the European Union" height="56">
</p>

This application has been produced receiving funding from the European Union. The content of this application is a product of the TOURAL project Consortium, and it does not necessarily reflect the opinion of the European  Union. The authors and contributors of this document have taken any available measure in order for its content to be accurate and lawful. However, neither the project consortium as a whole nor the individual partners that implicitly or explicitly participated in the creation and publication of this application may be held responsible for any damage, financial or other loss or any other issue that may arise as a result of using the content of the application or any of the project outputs that the application may refer to.

## License

GreenBluePEF is open source under the [MIT License](LICENSE). The bundled data keeps the licence of its source
(Open Government Licence v3.0, CC BY 4.0, public domain): see [DATA_SOURCES.md](DATA_SOURCES.md).

---

<p align="center">Made by <a href="https://futuresite.it"><strong>Future Site</strong></a> with <a href="https://mariteaminstitute.gr/"><strong>MariTeam Institute</strong></a> for the <a href="https://toural-project.eu/"><strong>TOURAL project</strong></a></p>
