# Client: SMP NU Al Ma'ruf Kudus

First client of SPMB (academic year 2027/2028). This folder is **data for one
installation**, not code: the application stays white label (D-050, D-054).

| Item | Value |
| --- | --- |
| Domain | `spmbsmpnualmarufkudus.web.id` |
| Parent organisation | LP Ma'arif NU (logo in the website footer) |
| Brand colour | `#005c2f` (green of the school logo; NU green family), accent yellow `#f5c400` from the logo, used in the share image |
| Cloudflare | Arumi Studios' account (developer) |
| Hostnames | production `spmbsmpnualmarufkudus.web.id`, staging `staging.…`, console `konsol.…`, SSH `ssh.…` (tunnel, `docs/deployment.md`) |

## Files

- `originals/` — logos as delivered by the school (do not edit): square logo, landscape logo for light
  and dark backgrounds, LP Ma'arif NU logo.
- `branding/` — the branding pack loaded into the app: trimmed/resized logos, `favicon.png` (64 px),
  `icon.png` (512 px, white background, home-screen icon), `share.png` (1200 × 630 link preview) and
  `branding.json` (settings + image file names).
- `berkas-contoh/` — example files applicants download next to a document type ("Unduh contoh"),
  named `<document type code>.<pdf|doc|docx|jpg|png>`. `sk-aktif.doc` is the school's letter
  template for "Surat Keterangan Aktif dari SD/MI" (letterhead of the SD/MI, principal's statement
  that the child is still a pupil, school year 2026/2027). `spmb:branding` installs each file and
  switches it on when that type has no example yet; the school can replace or hide it in
  Pengaturan → Berkas Wajib. Only files in this folder: anything else is skipped with a note.
- `setup.json` — the school's setup (`docs/modules/pendaftaran.md`, "School setup from the client pack"):
  Kelas Reguler (code 1) and Kelas Tahfidz (code 2) with the extra statement "siap dan bersedia untuk mondok"
  (D-115, D-116), number format `{YY}{G}{K}{NNN}` with one counter per academic year (D-117), document kinds
  (D-118) and the 2027/2028 waves (D-121). Added only when missing; what staff changed is kept
  (`--perbarui-setup` overwrites).
  - **Confirmed** (decisions): classes and codes, the Tahfidz statement, the number format and counter scope,
    upload vs paper documents.
  - **Defaults to confirm with the school**: wave dates (from the school's document: wave 1 1 Jan–28 Feb 2027,
    wave 2 24 Mar–30 Apr, wave 3 1 May–31 Jul with "test schedule announced later"), wave opening time 00:00 WIB
    (round 3 still asks 00:00 or 08:00), no quotas, no announcement or re-registration times yet, and the
    Kelas Tahfidz description text.
  - Not in the pack: the paper types KTP ayah, KTP ibu, KTP/KIA anak and piagam (D-118) do not exist as
    document types; the school adds them in Pengaturan → Daftar Berkas.
- `source/share.html` — source of `share.png`. Re-render with Playwright at 1200 × 630 from inside
  `source/` after changing the year or text.

## Load into an installation

On the server (`docs/deployment.md`; the pack is inside the image):

```bash
spmb spark production spmb:install          # migrations, Super Admin (first time only)
spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding
```

Locally (Laragon): `php spark spmb:install` and `php spark spmb:branding clients/smp-nu-al-maruf-kudus/branding`.

The same command loads `tanya-jawab.json` (only into an installation without questions), `setup.json`
and the files in `berkas-contoh/` (see above). Running it again is safe. A `setup.json` with any problem
(for example a wave that overlaps one the school already entered) is refused as a whole: nothing of it is
written, and the message names the problem.

Then the school completes Pengaturan → Identitas Sekolah (address, phone, WhatsApp, email) and checks the
waves (Pengaturan → Gelombang). Everything stays editable in the admin.
