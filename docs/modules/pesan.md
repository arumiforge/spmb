# Module Pesan (WhatsApp sending)

"Pesan WhatsApp", built in overhaul stage 14 (D-125, D-157, D-158, D-159). Requires Pendaftaran. Sends WhatsApp
messages to parents through a provider (Fonnte for the first client) or, without one, offers the ready-message
buttons of D-125 step 1 / D-139. Sidebar: Kirim Pesan and Riwayat Pesan (group Pengumuman), Templat Pesan and
Layanan WhatsApp (Pengaturan).

## Tables

| Table | Purpose |
| --- | --- |
| `notification_templates` | Code (fixed slug), name, body with `{nama}`-style placeholders, automatic `event` (`registration_received`, `result_published` or null), on/off, soft delete. Three starting templates are installed switched off |
| `notification_batches` | One send-out: a "Kirim" on Kirim Pesan (kind `manual`) or one automatic event (kind `event`); template, audience as chosen (filters or picked children, one-time key), total, skipped, scheduled time, who |
| `notifications` | Queue and delivery log in one: recipient (digits with country code), placeholder values, rendered body, status, attempts, unique `dedupe_key`, driver, provider message id, error, scheduled / next attempt / claim / sent / delivered / read times |
| `notification_events` | Every accepted webhook call, raw, with the message it matched (or null) |

Statuses: `queued` (Menunggu dikirim) → `sending` (Sedang dikirim) → `sent` (Terkirim) → `delivered` (Sampai) →
`read` (Dibaca), or `failed` (Gagal). A webhook moves a message forward only; a failure reported after `sent` and
before `delivered` still marks it failed (D-159).

## Placeholders (closed list, `Libraries\Placeholders`)

`{nama}`, `{nomor}`, `{sekolah}`, `{kelas}`, `{gelombang}`, `{tahun_ajaran}`, `{tautan_cek}`, `{jadwal_tes}`
(empty while `Tes.scheduleVisible` is off), `{hasil}` (only a result the applicant may see). Income, occupation,
interview, NIK/NISN and payment data can never be placeholders (D-126); templates with another `{…}` are refused.

## Pages and permissions

| Route | Page | Permission |
| --- | --- | --- |
| `admin/pengaturan/templat-pesan` (+ `tambah`, `<id>/ubah`, `aktifkan`, `hapus`) | templates, placeholder buttons, live example; one active template per automatic event | `pesan.atur` |
| `admin/pengaturan/layanan-whatsapp` (+ `hapus-token`, `alamat-baru`, `kirim-uji`) | driver (none / uji coba / Fonnte), encrypted token (last 4 characters shown), device number, pace, webhook address, test message | `sistem.modul` (Super Admin) |
| `admin/pesan` | Kirim Pesan: template → recipients (wave, test session, class, statuses, visible result, or picked children) → preview (count, skipped, one example) → send now or at a time; without a provider a list of "Buka WhatsApp" buttons | `pesan.kirim` |
| `admin/pesan/riwayat`, `riwayat/<id>` (+ `kirim-ulang`, `batalkan`), `<id>/kirim-ulang` | send-outs with counts per status; messages of one send-out; resend failed; cancel a scheduled one | `pesan.kirim` |
| Registration detail, tab "Pesan" (`#pesan`) | the child's messages, resend, "Kirim pesan ke anak ini" | `pesan.kirim` |
| `POST pesan/webhook/fonnte/<secret>` | Fonnte status webhook (CSRF exempt; wrong secret or device → 403, nothing stored) | public, secret |

`pesan.kirim`: Admin Sekolah, Panitia, Super Admin. `pesan.atur`: Admin Sekolah, Super Admin (D-130).

## Sending

- Drivers (`Libraries\Drivers`): `WhatsAppDriver` with `FakeDriver` (demo/tests; numbers ending 0000 fail for good,
  9999 fail retryably) and `FonnteDriver` (`POST https://api.fonnte.com/send`, token in `Authorization`,
  `countryCode` "62"). `Drivers::current()` follows `Pesan.driver`; null means no provider.
- Queue (`Services\MessageQueue`): one batch and one message per child with a valid number; insert-ignore on the
  unique dedupe key (template + registration + event, or `batch:<id>` for manual send-outs).
- Worker (`Services\QueueWorker`, `php spark pesan:kirim [--batas N]`): frees claims older than 10 minutes, claims
  due messages, sends `Pesan.batchSize` with `Pesan.pauseSeconds` between them, retries after 1, 5, 15, 60 minutes
  up to `Pesan.maxAttempts`. On the server: every minute (`spmb-pesan@<env>.timer`, `spmb pesan <env>`) and hourly
  in `spmb tasks`.
- Hooks (`Services\MessageHooks`, `Config/Events.php`): `registration_created` → template of
  `registration_received`; `results_published` (fired by `Pengumuman\Services\ResultPublisher::announce()` after
  the publication commits) → template of `result_published`. Only with the module on, a provider connected and the
  template active; errors are logged and never reach the registration or publication (D-125).

## Settings (`Config\Pesan`, `setting('Pesan.*')`)

`driver`, `fonnteToken` (encrypted, `Libraries\SecretBox`), `fonnteTokenHint`, `fonnteDevice`, `webhookSecret`,
`batchSize` (30), `pauseSeconds` (2), `maxAttempts` (4). The demo install sets the fake driver and switches the
three starting templates on (`DemoSeeder`).

## Audit

`notification_template_created/updated/deleted`, `notification_provider_updated` (token shown as
"[disembunyikan]"), `notification_batch_created`, `notification_retried`, `notification_cancelled`.

## Tests

`tests/unit/Pesan/` (placeholders, fake and Fonnte drivers with a mocked HTTP client), `tests/database/Pesan/`
(queue, worker, recipients, hooks incl. "publication survives a failing queue", command), `tests/feature/Pesan/`
(every route's permissions, templates, provider screen, webhook, send screens, history, Pesan tab), Vitest next to
the pages, Playwright `pesan.e2e.test.mjs`. No test calls the real Fonnte API.

## Later

Re-registration done → message (stage 15 hook); instalment and equipment recipients (D-125) with stages 16–17;
OTP access (D-122) once a provider runs.
