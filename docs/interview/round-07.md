# Interview — Round 7 (2026-12-19)

Focus: the owner-level open points left by R11, R12 and R13 (`docs/progress.md`, "From R11/R12/R13"). Technical open
points stay with the stages. Asked in Indonesian (D-200); recorded here in English.

## Questions

| # | Question | Options (recommended first) | Affects |
| --- | --- | --- | --- |
| R7-1 | Staff move a registration to another wave (D-251); the backup form already ignores wave quotas (D-047: "staff can always register at school") | a) a move may fill a wave past its quota too, with a warning that the wave is full · b) a move into a full wave stays refused | D-251, R13 code |
| R7-2 | Class quota (D-243 open since R8): today only waves have a quota | a) no class quota; waves only · b) an optional quota per class (a class shows "Penuh" and closes online registration for that class) | data model, form, R17 selection |
| R7-3 | The plan's yearly applicant limit (`plan.applicants_per_year`) also blocks the staff backup form | a) keep: the limit counts every registration, staff ones too · b) staff may pass the limit (the school sees a warning and Arumi Studios a notice) | billing, D-254 |
| R7-4 | Cancelled registrations count toward the plan's yearly limit | a) they do not count (same as wave quotas) · b) they count (every registration made) | billing, R11 |
| R7-5 | Subscription in read-only (D-232): applicants can still correct data and upload files on Cek Status | a) close corrections and uploads; applicants can still see status and download the card · b) keep them open | R12, D-232 |
| R7-6 | Staff who may not edit registrations see NIK, NISN and KK masked to the last four digits | a) keep masking · b) show in full to every staff member who can open the registration | R13, privacy |
| R7-7 | The backup form has no upload step; staff upload documents afterwards on the Berkas tab of the registration | a) keep (one place for files) · b) add an optional upload step to the backup form | R13 |

## Answers (owner, 2026-12-19)

The owner answered 1a, 2b, 3a, 4a, 5b, 6b, 7b; all recorded as D-255 and built in R13.

| # | Answer | Decision |
| --- | --- | --- |
| R7-1 | A staff move may fill a wave past its quota, with a warning | D-255 |
| R7-2 | An optional quota per class ("Penuh", closes the class online) | D-255 |
| R7-3 | The plan limit keeps counting staff registrations | D-255 |
| R7-4 | Cancelled registrations do not count toward the plan limit | D-255 |
| R7-5 | Corrections and uploads stay open in read-only | D-255 |
| R7-6 | NIK, NISN and KK shown in full to every staff member who can open the registration | D-255 |
| R7-7 | An optional upload step in the backup form | D-255 |
