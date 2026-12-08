# Data sources

GreenBluePEF ships with **free, openly licensed data only**. This page lists every source, its licence and the
credit you must keep, and explains every value that is derived or illustrative.

The software is MIT licensed. The data keeps the licence of its source (below). If you publish results, cite
the sources of the factors you used (the `source` and `licence` columns tell you which).

> **Results are estimates.** They are useful for research, teaching and awareness, but they are **not** a certified
> Product Environmental Footprint (PEF) study and must not be used for official claims or eco-labels without
> your own verified data.

## Emission factors: `data/emission-factors/open-factors-2025.csv`

140 rows, impact category **climate change (kg CO2 eq, GWP100)**. Other impact categories (water, land use, …) are
supported by the app but ship empty: no free dataset covers them for these activities.

Rebuild the file from the original downloads with `tools/build_open_factors.py` (instructions at the top of the script).

### Columns

| Column | Meaning |
|---|---|
| `code` | Material code used by the forms (e.g. `TRAVEL_CAR`). Keep codes stable. |
| `name` | Human-readable name |
| `material_category` | `SERVICE` or `PRODUCT` |
| `impact_category` | `CO2` (climate change) |
| `value`, `unit` | Factor value and unit, e.g. `0.16725` `kgCO2eq/(p·km)` |
| `country_iso2` | Empty = **generic** factor, used for every country without its own row |
| `year` | Data year. A study uses the newest factor whose year is not after the study's end year (or the oldest if all are newer). |
| `quality` | Where the value comes from, see below |
| `source`, `source_ref` | Publication and the exact table row / ID |
| `licence` | Licence of the source |
| `notes` | Assumptions and conversions |

### Quality labels

| Label | Meaning | Rows |
|---|---|---|
| `DESNZ` | Copied from UK DESNZ conversion factors 2025 (unit conversion only, e.g. per tonne → per kg) | 44 |
| `EMBER` | Copied from Ember electricity data | 28 |
| `IPCC` | From IPCC reports | 1 |
| `OWID` | From Poore & Nemecek (2018) via Our World in Data | 5 |
| `DERIVED` | Calculated from an open source with one stated assumption | 6 |
| `ILLUSTRATIVE` | **Assumption-based demo value.** Replace with your own data for real studies. | 56 |

### Sources

| Source | Used for | Licence | Link |
|---|---|---|---|
| UK Department for Energy Security and Net Zero (DESNZ), *Greenhouse gas reporting: conversion factors 2025* (flat file) | Fuels, travel, freight, water supply and treatment, waste disposal, material use | [Open Government Licence v3.0](https://www.nationalarchives.gov.uk/doc/open-government-licence/version/3/) | [gov.uk](https://www.gov.uk/government/publications/greenhouse-gas-reporting-conversion-factors-2025) |
| Ember (2026), lifecycle carbon intensity of electricity, processed by Our World in Data | Grid electricity: EU-27 average (generic) and each EU country | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | [ourworldindata.org](https://ourworldindata.org/grapher/carbon-intensity-electricity) |
| IPCC AR5 WGIII Annex III (Schlömer et al. 2014), Table A.III.2 | Renewable electricity (lifecycle medians) | Free to cite | [ipcc.ch](https://www.ipcc.ch/report/ar5/wg3/) |
| IPCC 2006 Guidelines, Vol. 5 Ch. 6 | Methane from untreated wastewater | Free to cite | [ipcc-nggip.iges.or.jp](https://www.ipcc-nggip.iges.or.jp/public/2006gl/vol5.html) |
| Poore, J. & Nemecek, T. (2018), *Science* 360:987, processed by Our World in Data | Demo food products | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | [ourworldindata.org](https://ourworldindata.org/grapher/ghg-per-kg-poore) |

**Required credits** (keep them when you redistribute the data):

- *Contains public sector information licensed under the Open Government Licence v3.0* (DESNZ).
- *Ember (2026), with major processing by Our World in Data. CC BY 4.0.*
- *Poore & Nemecek (2018), processed by Our World in Data. CC BY 4.0.*

### Derived values (`DERIVED`)

| Code | How it is calculated |
|---|---|
| `ENERGY_DIESEL_GENERATOR` | DESNZ diesel per kWh of fuel (net CV) ÷ 30% generator efficiency |
| `ENERGY_BIOFUEL` | DESNZ biodiesel per litre ÷ 9.2 kWh/L ÷ 30% efficiency (biogenic CO2 excluded, as DESNZ reports it outside scopes) |
| `WASTEWATER_DISCHARGE_SEA`, `WASTEWATER_NO_SPECIFIC_*` | IPCC 2006 defaults: Bo 0.6 kg CH4/kg BOD × MCF 0.1 × assumed 0.3 kg BOD/m³ × GWP100 28 |
| `WASTE_TRANSPORT_SMALL_CARGO_SHIP` | DESNZ general cargo ship 0–4999 dwt per tonne.km × assumed 50 t per trip |

### Illustrative values (`ILLUSTRATIVE`)

No free dataset gives footprints for diving equipment, tour materials or scuba tank filling. These rows exist so
the demo works end to end. Each one is **assumed mass × DESNZ material-use factor** (materials only: no
manufacturing, transport or use phase), or **assumed energy × EU-27 grid factor**. The assumed mass or energy is in
the `notes` column. Examples:

| Item | Assumption |
|---|---|
| Neoprene wetsuit | 2.5 kg × synthetic rubber (DESNZ "tyres" as proxy) |
| Aluminium tank | 14.5 kg × aluminium |
| Tank fill | 0.5 kWh per 12 L / 200 bar fill × EU-27 grid |
| Laptop, tablet | Metals only: **far too low**, electronics manufacturing is missing. Use the manufacturer's product carbon footprint. |
| Desalinated water | 3.5 kWh/m³ (reverse osmosis) × EU-27 grid |

**For real studies, replace these rows** with your own measured or published values (Admin → Emission factors →
Import CSV, or `php bin/console app:factors:import my-factors.csv --dataset=MY_DATA` and set
`EMISSION_DATASET_CODE=MY_DATA`).

### Things to know about the DESNZ waste factors

DESNZ waste factors count collection, sorting and disposal only. Recycling gets **no credit** for avoided virgin
material (that benefit is counted by whoever uses the recycled material). So recycling shows a small positive value,
not a negative one. Landfill of paper, food and textiles is high because of methane.

## Reference data: `data/reference/`

| File | Source | Licence |
|---|---|---|
| `countries.csv`, `cities.csv` (cities ≥ 15,000 people), `continents.csv` | [GeoNames](https://www.geonames.org/) `countryInfo.txt`, `cities15000.zip` | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |
| `airports.csv` (large and medium airports with scheduled flights) | [OurAirports](https://ourairports.com/data/) | Public domain |

Rebuild with `tools/build_reference_data.py`.

## Map tiles

The travel forms and the region editor show [OpenStreetMap](https://www.openstreetmap.org/copyright) tiles
(© OpenStreetMap contributors, ODbL). The public tile server is for light use only: for a busy instance, follow the
[tile usage policy](https://operations.osmfoundation.org/policies/tiles/) and use your own or a commercial tile provider.

## Demo data

Companies, people, regions, products and study numbers created by `app:seed --demo` are **AI-generated**. They are
semi-real (realistic values, close to real-world cases) but **not taken from official datasets**, and they do not
describe any real business or person.

## Front-end libraries: `public/vendor/`

All are free software; each folder keeps its licence file and `public/vendor/VERSIONS.txt` lists the versions.
Tabler (MIT), jQuery (MIT), Select2 (MIT), SweetAlert2 (MIT), ApexCharts 3.54.1 (MIT, the last MIT release),
Chart.js (MIT), DataTables (MIT), Leaflet (BSD-2-Clause), SortableJS (MIT), Boxicons (MIT / CC BY 4.0),
Font Awesome Free 5 (icons CC BY 4.0, fonts OFL 1.1, code MIT), Material Design Icons (Apache 2.0).
Update them with `tools/update-vendor.sh`.

## Logos

The GreenBluePEF logo belongs to the project. The TOURAL project logo and the EU emblem ("Funded by the European Union")
are shown because the project received EU funding; reuse them only as allowed by
[the EU emblem rules](https://commission.europa.eu/resources-partners/european-commission-visual-identity/visual-identity-and-eu-programmes_en) and the TOURAL project.

## Photos and illustrations
The photos and illustrations in `public/images/photos/` (page headers, equipment, fuels and transport, report covers, and the demo region, service and product cards in `demo/`) are **AI-generated** images made for this project, the same ones used in the production app. They show no real people, places or products, and may be reused with the software under its licence.
