# Roadmap

There are no dates (D-164): stages run in order, some in parallel, until the whole system is finished and tested;
then the first school moves to it. The stage table with goals, scope, "done when" and file ownership is
`docs/rewrite-plan.md` §13.

| Block | Stages | Scope | Status |
| --- | --- | --- | --- |
| Plan | R0 | Interview round 4, D-164…D-174, rewrite plan, `stack.env`, stack-aware cloud setup | **done** (this PR) |
| Foundation | R1, S1 | Laravel 13 skeleton replacing the previous code, tenancy core, provisioning command, leak tests, CI with PostgreSQL + Valkey, Renovate, Docker skeleton; server pre-flight (read-only) | next |
| Platform | R2, R3, R4, R5, R6, S2 | Settings, modules per school, plan limits, audit; frontend foundation (Inertia SSR, kits from `react`); PDF engines; auth, roles, support access; reference data; staging stack | planned |
| Central panel | R7, R8, R9 | Schools, domains, provisioning, platform settings; school settings + presets; plans, subscriptions, manual payments | planned |
| Parity with the previous system | R10…R20 | Public site, registration, applicant access + card, staff registrations + documents, Tes + scores, announcements + results, Asisten, WhatsApp, re-registration + interview, Situs admin, Riwayat, Statistik, Analitik, Panduan | planned |
| Further features | R21, R22, R23 | Payments (D-128), equipment (D-129), reports | planned |
| Launch | S3, S4, R24, S5, S6 | Domains + ingress, backups + restore drill, release candidate, production on `sigrak-1`, first school (SMP NU Al Ma'ruf Kudus) on its own domain | planned |

After R20 the owner deletes the `react` branch, the read-only reference to the previous code (`rewrite-plan.md` §8).
