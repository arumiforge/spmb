## Summary

Rewrite stage R9: central panel II — plans (Paket), subscriptions (Langganan), subscription payments with proofs,
invoices and receipts, the daily lifecycle with the open-wave hold, the subscription gate on school hosts, and
reminders. Built in waves; this PR is updated after each wave.

- Foundation: central billing schema (subscriptions, append-only history, invoices, payments, proofs, reminders,
  counters), `SubscriptionChanges` as the only writer, `PlanLimits` reading the subscription's plan, core module
  `langganan` (permission `sistem.langganan`), Platform menu entries, D-230.

## Modules / areas

billing (central), platform, tenancy gate, settings catalogue (platform.subscription.*)

## Checklist

- [x] `composer test` and `composer lint` pass
- [x] Migrations run cleanly and are reversible
- [ ] New pages: Indonesian friendly copy, Indonesian URL slugs, breadcrumbs, responsive (360 px → 1920 px)
- [x] New permissions declared and checked; audit log for applicant data changes
- [ ] Guide pages (`/panduan`) updated for affected roles
- [ ] Docs updated (`docs/`, `CHANGELOG.md`)
- [x] Commits authored by Arumi Studios, no AI attribution lines
