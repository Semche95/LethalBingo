---
id: TASK-37
title: Restrict the visibility of teams, bingos and games to referee groups
status: Done
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-22T18:41:00Z'
labels:
  - game-management
  - referee-dashboard
  - accounts
dependencies:
  - TASK-38
priority: medium
type: feature
ordinal: 41000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Today, every referee sees and edits all teams, all bingos and all games. Referees must be split into organizer groups: the referees of a group prepare and referee their own bingos together, and know neither the content nor the referees of the other groups. A group can have a single referee.

Chosen rules:
- a referee belongs to a single group;
- a game, its team and its bingo always belong to the same group;
- only the administrator, who technically manages the application, creates the groups and assigns the referees to them;
- the administrator sees the content of all groups;
- the scoring rules, computed ones included, also belong to the group: each group has its own rules and coefficients.

**See also**
- TASK-38: Add an accounts administration page
- TASK-20: Allow entering the rules in the dashboard

**Clarifications**
- Group management (create, rename, delete) is done on the same page as the account list of TASK-38: an "Accounts" block and a "Groups" block. A referee's group is chosen in their account form.
- A group can only be deleted if it is empty (no referee, team, bingo, game or rule), with confirmation.
- The migration creates a default group and attaches to it all the existing teams, bingos, games, rules and all referees.
- The administrator belongs to no group; their team, bingo and rule creation forms have a required "Group" field.
- Every referee account necessarily has a group: the field is required when creating a referee and when switching an account to the referee role (page of TASK-38).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Each referee belongs to a single group
- [x] #2 Each team, bingo and game belongs to a group, and a game can only link a team and a bingo of its group
- [x] #3 A referee only sees and edits the teams, bingos and games of their group, and does not see the referees of the other groups
- [x] #4 Only the administrator creates the groups and assigns the referees to them
- [x] #5 The administrator sees and edits the content of all groups
- [x] #6 Groups are created, renamed and deleted (only empty ones, with confirmation) on the accounts page
- [x] #7 The migration attaches all the existing data and all referees to a default group
- [x] #8 A referee account always has a group
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [x] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [x] #2 Every entity change comes with its migration and updated fixtures
- [x] #3 The docs affected by the change (`docs/`, `AGENTS.md`, `.claude/`) are updated
- [x] #4 `just test` passes
- [x] #5 `just sf lint:container` passes
- [x] #6 `just phpstan` passes
- [x] #7 `just cs` passes
- [x] #8 `just rector` passes
<!-- DOD:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Orchestration stopped before any code: design to be validated (design.md). Proposal: RefereeGroup entity; User.group nullable (required for ROLE_REFEREE); Team, GameRound, Game, Rule.group non-nullable; uniqueness of Rule.computedMeasure per (group, measure); SameGroupGame validator; GroupVoter VIEW/EDIT; 404 on access by id outside the group; repository filtering through a GroupScope service; checks in mount and each LiveAction; group field visible to the admin only; Admin/GroupController + GroupService; migration with default group; fixtures with 2 groups. Open questions: group change by a referee, group change with linked games, group of a demoted referee, group display, fixture accounts, computed rules per group.

User decisions: design validated (voter + repository filtering, 404 on access outside the group); only the admin changes the group of an existing team, bingo or rule; group change refused as long as games are linked; group emptied when a referee becomes an administrator; no group display on the referee side; fixtures: groups "Alpha Company" and "Beta Company", bracken admin without a group, yippee in Alpha, new referee coilhead (password h) in Beta; when a group is created, a full set of computed rules (coefficient 0) is created for it automatically.

User decision: keep the automatic Doctrine filter (RefereeGroupFilter, inactive for the admin and anonymous players) instead of the initially validated voter.

User decisions after review: group change blocked by a greyed-out field with an explanation (instead of an error message) for a team or a bingo that has games; computed rules identical for all groups, only their coefficient depends on the group, group frozen; group of a free rule greyed out as long as a bingo applies it; bingo list split by group for the admin, with season, round and Fill buttons per group.

User decision: the rollback (down) of the groups migration fails cleanly, with a clear message, if there are duplicate team or computed rule names between groups; no data is deleted.

Orchestration stopped after 3 verifications. Last report (FAIL): (1) migrations/Version20261121121008.php down(), 2nd fetchOne: the rule duplicate check also counts free rules (computed_measure NULL), so the rollback fails as soon as there are two free rules; add WHERE computed_measure IS NOT NULL. (2) Missing test tests/Repository/GameHighlightRepositoryTest.php for findOneWithGame (found with its game, null if the filter excludes the game). All the other points satisfied, 5 checks OK (576 tests). Unrequested admin additions reported: group displayed on the team cards, the rules list and the bingo form; Content column in the groups table; "Change role" button renamed "Save". Visual check not done.

Resumed: down() of the migration is no longer blocked by free rules, GameHighlightRepository tested, empty group deletable with its computed rules, 404 on /referee/team/{id} outside the group, README up to date. Review PASS. Visual check: coilhead only sees the 2 teams of Beta, 404 on editing a team of Alpha, /admin/users page with Accounts and Groups blocks, creation then deletion of an empty group (computed rules deleted with it). Minor visible defect: plural agreement in the Content column ("1 referees").
<!-- SECTION:NOTES:END -->
