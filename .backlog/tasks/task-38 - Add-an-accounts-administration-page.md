---
id: TASK-38
title: Add an accounts administration page
status: Done
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T17:19:00Z'
labels:
  - accounts
dependencies: []
priority: medium
type: feature
ordinal: 42000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Referee accounts cannot be managed from the application. A page reserved for administrators, separate from the profile, must allow creating a referee account, changing an account's role and resetting its password.

**See also**
- TASK-37: Restrict the visibility of teams, bingos and games to referee groups

**Clarifications**
- Account creation and reset: the password is randomly generated and shown only once to the administrator, who passes it on; the referee then changes it in their profile.
- Assignable roles: referee or administrator. An administrator can neither change their own role nor delete their own account.
- A role change or a password reset closes the open sessions of the account concerned (increment of `sessionVersion`).
- The page also allows deleting an account, with confirmation (`ConfirmModal`).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The page is only accessible to administrators
- [x] #2 An administrator can create a referee account
- [x] #3 An administrator can change an account's role
- [x] #4 An administrator can reset an account's password
- [x] #5 An administrator can delete an account, with confirmation, except their own
- [x] #6 The created or reset password is generated and shown only once
- [x] #7 An administrator cannot change their own role
- [x] #8 A role change or a reset closes the open sessions of the account
- [x] #9 An administrator cannot reset their own password from this page (they change it in their profile)
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [ ] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [ ] #2 Every entity change comes with its migration and updated fixtures
- [ ] #3 The docs affected by the change (`docs/`, `AGENTS.md`, `.claude/`) are updated
- [ ] #4 `just test` passes
- [ ] #5 `just sf lint:container` passes
- [ ] #6 `just phpstan` passes
- [ ] #7 `just cs` passes
- [ ] #8 `just rector` passes
<!-- DOD:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Orchestration stopped: open point reported by the implementer. They blocked (interface and server) the reset of an administrator's own password, not planned by the task, otherwise the admin would be logged out before seeing the generated password; they change their own from their profile. Unrequested additions as well: "Accounts" link in the navigation bar (admins only), NotBlank, Length(3, 180) and UniqueEntity constraints on User::username. Page: /admin/users. Checks just test (531), lint:container, phpstan, cs, rector OK. Not yet reviewed nor visually verified.

User decision: keep the blocking of the reset of one's own password.

Review PASS. Visual check on /admin/users (bracken): Accounts link in the bar, account creation with password shown only once, role and reset disabled on one's own account, deletion confirmed by ConfirmModal, no console error. Minor remark: docs/SECURITY.md says "never stored in clear" while the password is in clear in the session for the time of one display.
<!-- SECTION:NOTES:END -->
