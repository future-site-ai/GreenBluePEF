#!/usr/bin/env python3
"""Build data/reference/{countries,cities,airports}.csv from open sources.

    python3 tools/build_reference_data.py --geonames-dir <dir> --airports airports.csv --out data/reference

Downloads (see DATA_SOURCES.md):
  GeoNames (CC BY 4.0)        https://download.geonames.org/export/dump/countryInfo.txt
                              https://download.geonames.org/export/dump/cities15000.zip
  OurAirports (public domain) https://davidmegginson.github.io/ourairports-data/airports.csv
"""
import argparse
import csv
import os

CONTINENTS = {"AF": "Africa", "AN": "Antarctica", "AS": "Asia", "EU": "Europe", "NA": "North America",
              "OC": "Oceania", "SA": "South America"}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--geonames-dir", required=True)
    ap.add_argument("--airports", required=True)
    ap.add_argument("--out", required=True)
    a = ap.parse_args()

    countries = {}
    for line in open(os.path.join(a.geonames_dir, "countryInfo.txt"), encoding="utf-8"):
        if line.startswith("#"):
            continue
        p = line.rstrip("\n").split("\t")
        if len(p) > 8:
            countries[p[0]] = {"country_iso2": p[0], "name": p[4], "capital": p[5], "continent": p[8],
                               "latitude": "", "longitude": ""}

    cities = []
    for line in open(os.path.join(a.geonames_dir, "cities15000.txt"), encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        iso, name, lat, lon = p[8], p[1], p[4], p[5]
        if iso not in countries:
            continue
        cities.append({"country_iso2": iso, "country": countries[iso]["name"], "city": name,
                       "latitude": lat, "longitude": lon})
        c = countries[iso]
        if c["capital"] == name and not c["latitude"]:
            c["latitude"], c["longitude"] = lat, lon
    cities.sort(key=lambda r: (r["country_iso2"], r["city"]))

    airports = []
    for r in csv.DictReader(open(a.airports, encoding="utf-8")):
        if r["type"] in ("large_airport", "medium_airport") and r["scheduled_service"] == "yes" \
                and r["iso_country"] in countries:
            airports.append({"country_iso2": r["iso_country"], "country": countries[r["iso_country"]]["name"],
                             "airport_name": r["name"], "iata_code": r["iata_code"],
                             "latitude": r["latitude_deg"], "longitude": r["longitude_deg"]})
    airports.sort(key=lambda r: (r["country_iso2"], r["airport_name"]))

    os.makedirs(a.out, exist_ok=True)

    def write(name, rows, fields):
        with open(os.path.join(a.out, name), "w", newline="", encoding="utf-8") as fh:
            w = csv.DictWriter(fh, fieldnames=fields, extrasaction="ignore")
            w.writeheader()
            w.writerows(rows)
        print(f"{len(rows):>6} {name}")

    write("continents.csv", [{"code": k, "name": v} for k, v in CONTINENTS.items()], ["code", "name"])
    write("countries.csv", sorted(countries.values(), key=lambda r: r["name"]),
          ["country_iso2", "name", "capital", "continent", "latitude", "longitude"])
    write("cities.csv", cities, ["country_iso2", "country", "city", "latitude", "longitude"])
    write("airports.csv", airports, ["country_iso2", "country", "airport_name", "iata_code", "latitude", "longitude"])


if __name__ == "__main__":
    main()
