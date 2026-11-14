# Contributing to GreenBluePEF

Thank you for your interest! Contributions of every size are welcome: bug reports, open emission factors,
documentation, translations and code.

## Ways to help

- 🐛 **Report a bug**: open an [issue](https://github.com/future-site-ai/greenbluepef/issues) with the steps to reproduce it, what you expected and what happened.
- 📊 **Improve the data**: propose better **openly licensed** emission factors, especially to replace rows marked `ILLUSTRATIVE` (diving gear, tour materials, tank filling). Include the source, the licence and the exact table or row.
- 💡 **Suggest a feature**: describe the problem you want to solve.
- 🌍 **Translate**: UI strings live in `translations/messages.<locale>.yaml` (see "Adding a language" below).
- 🧑‍💻 **Write code**: pick an issue labelled `good first issue` or `help wanted`.

## Development setup

See the [README](README.md#development). In short: `composer install`, a MariaDB database in `.env.local`, then
`doctrine:migrations:migrate`, `app:reference:import`, `app:factors:import`, `app:seed --demo`.

Run the checks before opening a pull request:

```bash
make qa        # lint Twig, YAML and the container, then PHPUnit (SQLite, no services needed)
```

## Project rules

- **Open data only.** Every emission factor needs a source anyone can check, a licence that allows redistribution
  (public domain, OGL, CC BY, …) and a `quality` label. No ecoinvent or other paid/closed databases.
- **Keep material codes stable.** The form persisters look factors up by code (`TRAVEL_CAR`, `ENERGY_GRID`, …).
  Add new codes instead of renaming old ones.
- **Calculations live in `src/Service/StudyProcess/`** (one persister per form) and must use
  `EmissionFactorResolver`, never a hard-coded factor value.
- **Database changes** need a Doctrine migration in `migrations/`.
- **No secrets or personal data** in commits (`.env.local`, `.env.docker`, real names or emails in fixtures).
- **Front-end libraries** go through `tools/update-vendor.sh` (free licences only), not CDNs.
- Write tests for calculation changes (`tests/StudyCalculationTest.php` shows how).

## Adding a language

The app is English only. To add one (e.g. Italian):

1. Add `it` to `enabled_locales` in `config/packages/translation.yaml` and to the `_locale` requirement in `config/routes.yaml`.
2. Create `translations/messages.it.yaml`.
3. Add translated names for categories and questions (they are translatable entities).

## Pull requests

- Keep them small and focused, with a clear description (the template will guide you).
- Make sure `make qa` passes and update the docs when you change behaviour.
- By contributing you agree that your contribution is licensed under the MIT License.
