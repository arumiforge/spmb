# Bundled reference lists

Public lists shipped with the application and loaded into the reference database (`regions`, `schools_reference`,
`reference_versions`) by `php artisan referensi:import`. They hold no personal data.

| Folder | Dataset | Contents |
| --- | --- | --- |
| `wilayah/` | `wilayah` | Administrative regions of Indonesia: provinces, regencies and cities, districts, villages. One file, `wilayah.json.gz`, a JSON list of `[code, name]` pairs; codes look like `33`, `33.04`, `33.04.01`, `33.04.01.2001`. Source and licence in `manifest.json` and `LICENSE.txt`. |
| `sekolah-sd-mi/` | `sekolah-sd-mi` | SD and MI schools, one `<province>.json.gz` per province. Each file is a JSON list of objects with `npsn`, `nama`, `bentuk_pendidikan` (`SD` or `MI`), `status_sekolah` (`NEGERI` or `SWASTA`), `desa`, `kecamatan`, `kabupaten`, `provinsi` as written by the source (`Kec. …`, `Kab. …`, `Kota …`, `Prov. …`). |

## Manifests

Each folder has a `manifest.json` with the list's `version` and the expected counts. The import checks every file
against its manifest before it writes anything and refuses on any mismatch:

- `wilayah/manifest.json`: `sha256` of `wilayah.json.gz`, the total number of regions and the count per level
  (`provinces`, `regencies`, `districts`, `villages`).
- `sekolah-sd-mi/manifest.json`: the total `schools` and, per file, `schools`, `sd` and `mi`.

The tests in `tests/Unit/Referensi/BundledListsTest.php` check the committed files against the manifests.

## Importing

```bash
php artisan referensi:import                       # both lists, regions first
php artisan referensi:import --only=wilayah        # or --only=sekolah-sd-mi
php artisan referensi:import --force               # load again even if this version is already loaded
php artisan referensi:import --path=/other/folder  # lists from another folder with the same layout
```

The import writes through the `reference_owner` connection; the application itself only reads the reference
database. A list whose manifest version is already recorded in `reference_versions` is skipped unless `--force` is
given. Each run that loads something writes one central audit event (console actor `referensi:import`) with the
lists, their versions and the counts.

Rules for schools (D-058):

- A school is matched by NPSN, else by name, district and regency. Numbers that are not eight digits (the source's
  `NP…` placeholders) are not stored as NPSN; such schools are matched by name.
- Rows are never deleted, `is_active` is never changed, and an empty cell never overwrites a stored value.
- Region codes are found from the region names in memory (port of the old `RegionMatcher`); a school whose village
  cannot be matched keeps the codes that could be matched and its region names as written by the source.
- Every school loaded from these lists gets `source = 'bundled'` and the manifest version.

Regions are upserted by code and never deleted.

## Updating a list

1. Replace the data files, keeping the format above.
2. Update the manifest: a new `version`, the counts and, for `wilayah`, the new `sha256`
   (`sha256sum wilayah/wilayah.json.gz`).
3. Run `composer test` (the bundled-list tests must pass), then `php artisan referensi:import` on each environment.
