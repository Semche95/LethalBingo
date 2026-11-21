# Game page specification

Reference document on the expected behavior of the game page (`/game/{slug}`), on the referee side and the players' side. The timer has its own specification: `docs/TIMER.md`.

---

## 1. General principle

The page is the same for everyone: players follow it, the referee drives it. **The server decides what everyone sees**: nothing that must stay hidden from the players is sent in their page, even hidden with CSS.

- Route `app_game` (`GameController::game()`), 12-character alphanumeric slug, game loaded by `GameRepository::findOneForPlay()`. An unknown slug returns a 404.
- The page is public: no account is required. Players have no account, they follow their game through its unique link.
- The slug is drawn at random when the game is created (`Game::generateSlug()`). The referee can regenerate it from the game form ("New link"): the old link then stops working. `Game::setSlug()` refuses (`InvalidArgumentException`) any slug outside `Game::SLUG_PATTERN`, and the `game.slug` column (`VARCHAR(12)`) carries a CHECK constraint `game_slug_format` with the same format.
- No account username is displayed to players: nothing they see depends on the `username`.
- A team plays each round only once: in the game form, the rounds already played by the chosen team are greyed out (the round of the edited game stays available), and the `UniqueTeamRound` constraint on `GameDto` refuses a duplicate on save.

### What each profile sees

- **Player** (anonymous, or logged in without `ROLE_REFEREE`): title (bingo, team, status), timer, board, reminder of the round's rules, Theme and Home buttons. No controls: players only watch (the theme is a browser display setting, with no request to the server).
- **Referee** (`ROLE_REFEREE`), in addition: Notes panel, card of the game's actions (date, back to the dashboard, Start / Stop / Reset, highlights once the game is over), buttons on each square, Steps card, History panel, timer controls.
- **Administrator** (`ROLE_ADMIN`): like the referee, plus the timer debug buttons if `DEBUG_TIMER=true` (`docs/TIMER.md`, section 3).

### Referee groups

A referee belongs to a group and only sees the teams, bingos, games and rules of their group (Doctrine filter `RefereeGroupFilter`, `docs/SECURITY.md`); a game belongs to the group of its team, which is also that of its bingo. On a game page, a referee therefore cannot open the game of another group. The administrator sees all groups.

### Server-side guarantees

The Live Components endpoint is public: hiding a button is never enough. Every mutation is protected by the role on the server side:

- `#[IsGranted('ROLE_REFEREE')]` on `GameFrame::startGame`, `stopGame`, `resetGame`, on `BingoCard::reveal`, `conceal`, `validate`, `invalidate`, and on the timer actions;
- `GameHistory::__invoke` is reserved for the referee: a player asking for the history gets nothing;
- the warning about the unfinished previous round (`GameFrame::getPreviousRoundStatus`) is only computed for the referee; it never blocks `startGame` on the server side;
- `GameController::saveNotes` and `GameHighlightController` are reserved for the referee.
- `TeamForm::save`, `addCollectionItem` and `removeCollectionItem` are reserved for the referee and refused (400) on a locked team; `BingoController` never saves a locked bingo (section 2).

---

## 2. Game lifecycle

States (`Game`):

- **not started**: `startedAt` is null;
- **in progress** (`isInProgress()`): started and not yet stopped. A paused game, or one whose countdown is at zero, stays in progress;
- **finished** (`isFinished()`): `finishedAt` is set.

The status is displayed under the title: "Not started", "In progress" (animated green dot) or "Finished".

### Locked bingo and team

As soon as one of its games has started (`Game::isReadOnly()`), whether in progress, paused, at countdown zero or finished, a bingo (number, season, rules, squares) or a team (name, members, captain) can no longer be modified (`hasStartedGame()`, trait `HasStartedGameTrait`). Its form is displayed disabled, without a Save button, with an alert giving the reason; the server refuses the save. Resetting puts the game back to "not started" and lifts this lock. Deletion stays refused as soon as a game exists, even a not started one. Scoring rules are not locked ("Points", section 4).

### Referee actions

- **Start** (`GameFrame::startGame` → `GameTimerService::start`): only if the game is not started. No confirmation, unless the team has not finished the previous round: the button then opens the `start-game-modal` modal, which gives the reason and allows starting anyway.
- **Unfinished previous round** (`GameService::previousRoundStatus`, `PreviousRoundStatus`): the previous round is the one in the same season whose number is the game's minus 1 (`GameRepository::findPreviousRoundGames`). The referee is warned if no game of the team for that round is finished: no game created, game not started (or reset), game in progress. Round 1 of a season never warns, and the progress of the other teams is not taken into account. It is only a warning: it never prevents the start. Computed only for the referee before the start, never for the players.
- **Stop** (`stopGame`): confirmation through the `stop-game-modal` modal, only if the game is in progress. Only `finishedAt` changes (date rules: `docs/TIMER.md`, section 3).
- **Reset** (`resetGame` → `GameService::reset`): confirmation through the `reset-game-modal` modal (irreversible action), as soon as the game is started, finished included. In a transaction: timer reset to zero, deletion of the revealed and validated squares, of the action history, of the highlights and of the free rule values.
- **The referee's notes (Notes panel, on the left) are never deleted**, neither by the reset nor by any other action on the game: they belong to the referee, not to the course of the game (section 4).

An action that does not match the state of the game does nothing (starting a started game, stopping a game not started…).

### Stopping reveals all squares

**Only the referee stopping the game reveals all squares to the players.** Time reaching zero never ends the game (`docs/TIMER.md`, section 3). Once the game is over:

- players receive all labels, and see which squares were validated;
- all square buttons disappear, the board is read-only;
- highlights stay viewable, read-only;
- the history stays readable.

---

## 3. Board

5 × 5 board (`GameRound::MAX_ROWS`, `MAX_COLS`). Rows are letters (A to E), columns are digits (1 to 5): a square is designated by its coordinates (`B4`). Each cell carries the id `square{row}{column}`.

### Square visibility

- **Always-visible squares**: a fixed pattern of 7 squares, A3, B4, C1, C3, C5, D2, E3 (`BingoService::VISIBLE_SQUARES`). They cannot be hidden.
- **Revealed squares**: the other squares, which the referee reveals one by one (`BingoSquareRevealed`) and can hide again.
- A square can be displayed to players if it is always visible, revealed, or if the game is over (`BingoCard::isSquareContentShowable()`). **Before the start too**: players already see the always-visible squares and all those the referee has revealed. The referee always sees everything.

**Server-side filtering** (`BingoService::gameSquares()`): as long as the game is not over, the label and the category of a square that cannot be displayed are not sent to players. They see `???` in its place. Squares are reread on every render, never stored in a LiveProp.

### Visual states

- **Masked** (`bingo-square-masked`, hatched background): a square the players do not see yet. The referee also sees it hatched, with its label, to know what is hidden from the players.
- **Validated** (`bingo-square-validated`, green background and checkmark): displayed only if the square can be displayed. **A player never sees that a still-masked square has been validated.**
- Squares touch and share a single border; the green edge of a validated square is drawn inside the square.

### Referee buttons

Displayed at the top of each square, only for the referee and as long as the game is not over. The icons show the current state of the square, not the next action.

- **Reveal / hide**: possible before the start and during the game. Disabled for always-visible squares.
- **Validate / invalidate**: only during the game in progress, including when paused and once the countdown is at zero.

Server rules (`GameSquareService`): revealing and hiding are refused once the game is over, validating and invalidating outside a game in progress; the square must belong to the game's bingo. Actions on a game's squares go through a lock (`game-squares-<id>`): two referees clicking at the same time do not create a duplicate.

---

## 4. Referee tools

### Steps

"Steps" card under the board (`GameSteps`), as long as the game is not over: for each category, the squares not yet validated **in this game**, sorted by row then column (`BingoSquareRepository::findNotValidatedWithCategory()`). Several teams can play the same bingo: a square validated by another team remains a step of this game. A click on the coordinates scrolls to the top of the page and makes the square blink in the board (`game--game-frame#scrollToSquare`, class `blink`).

### History

Side panel (`GameHistory`), reserved for the referee, opened or closed on demand like the notes:

- actions on squares (revealed, hidden, validated, invalidated) and highlights, from oldest to most recent, with their count;
- before the start: time only; afterwards: time elapsed since the start (pauses included) and time;
- a "Launch · HH:MM:SS" line separates the actions done before and after the start;
- only a real change of state is logged (`GameSquareAction`): revealing an already revealed square adds nothing. Start, stop and notes are not logged; the reset empties the history.

### Highlights

Moments marked by the referee during the game (`GameHighlights`, `GameHighlightController`):

- marking and list in the timer controls during the game; read-only list in the actions card once the game is over; nothing before the start;
- can only be marked, annotated and deleted during the game in progress, including when paused and once the countdown is at zero; once it is over, the server refuses them (400);
- during the game, the list shows the marking time (`markedAt`); once the game is over, the time and the duration since the start (`markedAt − startedAt`, pauses and time spent at zero included);
- each highlight can receive a note (automatic save) and be deleted, with a confirmation in the row itself;
- the list is managed by the client (`data-live-ignore`): a Live re-render must not erase a highlight that has just been added. Since Live never removes an element marked this way, the component is placed in a container that itself disappears on reset.

### Points

Once the game is over, the solid "Points" button, the main action of the actions card next to the highlights list, opens the `game-points-modal` modal (`GamePoints`, `GameScoreService`). Reserved for the referee, absent if the round applies no rule:

- one row per rule of the round, in the order of the Rules tab (computed rules then free rules, by id): value, coefficient and points (value × coefficient), then the total; detailed scale in doc-1;
- computed rules, on validated squares: number of validated squares, lines of 4 and lines of 5 among the 16 lines of the board (5 rows, 5 columns, 2 diagonals of 5 squares, 4 diagonals of 4 squares). A line of 4 is made of 4 contiguous validated squares (positions 1 to 4 or 2 to 5, or a whole diagonal of 4 squares); a complete line only counts as a line of 5;
- free rules: value entered by the referee once the game is stopped (one field per rule, "Save values" button, action `GamePoints::saveRuleValues`), 0 until entered. The points and the total follow the typed value even before saving, which closes the modal and confirms with a "Values saved" toast (`points:saved` event, `game_frame_controller.ts`). The server refuses the entry before the stop and ignores any rule that is not a free rule of the round (`GameRuleValue`, one value per game and rule);
- points are recomputed on every display: a modified coefficient also applies to games already played;
- removing a rule from a round deletes its values in the games of that round (`BingoService::update`); the reset deletes them all (section 2).

### Notes

Referee side panel, hidden by default:

- automatic save while typing (`app_game_save_notes`), with the state displayed under the field ("Saving...", "Notes saved", "Error while saving");
- editable before, during and after the game;
- **never deleted by the reset** (section 2);
- neither broadcast in real time nor shown to players;
- the panel opening and the field height are remembered per game in the browser (`localStorage`).

---

## 5. Real time

Every mutation of the game is broadcast through Mercure on the topic `game/<slug>`, published only by `GameService::refreshGameFrame()` and, for `gameLinkRevoked` on the old topic, by `GameService::regenerateSlug()`. **The message contains no game data**: only an event name and the server time. Each client then reloads the affected components, and the server refilters what each one is allowed to see.

| Event | Published after | Components reloaded |
|---|---|---|
| `gameFrameRefresh` | start, stop, reset, game edit | all |
| `bingoCardRefresh`, `gameStepsRefresh` | action on a square | board, history, steps |
| `gameHistoryRefresh` | highlight added, noted or deleted | history |
| `gameTimerRefresh` | timer action (`docs/TIMER.md`) | timer |
| `gameLinkRevoked` | game link regeneration, published on the old topic | none: the page reloads (404), the referee is sent to the game page, on the new link (route `app_referee_game_play`, by id: the Mercure message never carries the new slug, which the excluded player could read) |

**Link regeneration.** The slug travels in the signed state of every Live `Game` property (`GameLinkHydrationExtension`). A player page opened with the old link is refused with a 404 by any component that reloads (even after a missed sleep): it receives neither data nor the new link. Referees are never refused: a referee page that missed `gameLinkRevoked` reopens on the new topic as soon as the reload renders the new Mercure URL (`mercureUrlValueChanged`). `GameService::regenerateSlug()` publishes `gameLinkRevoked` on the old topic so these pages reload right away.

After a sleep, a network return or a Mercure reconnection, the connection is reopened then the whole game reloaded (`gameFrameRefresh` emitted locally), to catch up on missed messages (`docs/TIMER.md`, section 1).

---

## 6. Mutation security

- **Live actions** (start, stop, reset, squares, timer): no token, the protection comes from the Live endpoint, which requires headers that a third-party site cannot send without a CORS preflight. The role is checked by `#[IsGranted]`.
- **`fetch` requests** (notes, highlights): per-game session CSRF token (`save-notes-<id>`, `game-highlights-<id>`), sent in the `X-CSRF-Token` header (`postJson()`), checked by `CsrfGuard`, refreshed every 10 minutes. An invalid token returns a 400 rather than a logout.

---

## 7. Layout

Order of the blocks, from top to bottom:

1. title: name of the bingo, then team and status on the same line;
2. timer (`docs/TIMER.md`); once the game is over, replaced by "Game duration" for a game without a time limit, absent otherwise;
3. referee actions card: start or stop date, "Back to the dashboard" on the left, main action in the center (Start, Stop, or highlights list and Points button), Reset isolated on the right;
4. board;
5. Steps card (referee, absent once the game is over), before the rules because it is more useful to the referee during the game;
6. Rules card: the scoring rules of the game's round, label and coefficient, absent if the round applies none; visible to everyone.

Floating buttons: Notes at the top left; Theme then Home at the top right, to the left of the History button.

### Timer

- The time is **always centered**, whatever the elements next to it: the icon to its left and the "PAUSED" badge to its right are placed out of the flow and do not shift it; equal space is reserved for them on each side.
- The referee's controls are to the right of the time on a large screen, below it on a phone.

### Design

- Palette specific to the page, in a light theme (warm "terminal paper") and a dark one, defined on `body.game-page` in `assets/styles/game/palette.css` (light on `.game-page`, dark on `[data-bs-theme="dark"] .game-page`): HUD orange for the main action and the time, green for validation, blue for information, yellow for highlights and pause, crimson reserved for the reset, distinct from the Tabler red kept by Remove. The Tabler variables (`--tblr-*`) are rewired to this palette in `assets/styles/game/theme.css`. No hard-coded color in the rules.
- AA contrast in light theme: orange or yellow text goes through `--app-primary-text` or `--app-yellow-text`, only on the background or the surface (never on `--app-surface-3`); `--app-green` is never a text color; the button of a validated square keeps a dark text (`--app-on-primary`) on the green, hover in `--app-green-hover`.
- 3270 font (`assets/fonts/`) for titles, HUD labels, digits and coordinates; Tabler's font for text.
- Solid button: the main action of the actions card. The others are outlined or subtle, Reset in a crimson outline (solid in its confirmation modal).
- The page's modals (start, stop, reset, `ConfirmModal`) reuse the card surface and a 3270 title. The confirmation buttons for start and stop are orange, like the buttons that open them.
- Maximum width of 1140 px. **Readable at 375 px, without horizontal scrolling.** Margins leave room for the floating buttons on a phone, no more.

### Height on a Full HD screen

**On the players' side, on a Full HD screen (1920 × 1080), the timer and the five rows of the board must always fit together in the window**, minus the system taskbar and the browser bar. Reference usable height: **990 px**. It is measured from the top of the timer card to the bottom of the board: the title may be scrolled out of the screen. The rule also holds for long square labels. It does not apply to the referee, whose actions card sits between the timer and the board. Any increase in the height of the timer or squares on the players' side is checked at this size.

---

## 8. Tests

- `tests/Controller/GameControllerTest.php`: public page, label filtering before, during and after the game (always-visible and revealed squares from before the start), 404, notes.
- `tests/Service/GameServiceTest.php`, `GameSquareServiceTest.php`, `GameSquareServiceRulesTest.php`, `GameSquareServiceSquareActionsTest.php`, `BingoServiceTest.php`, `GameScoreServiceTest.php`: lifecycle, previous round warning, square rules by state, lock, visible pattern, points calculation and free rule entry.
- `tests/Twig/GameHistoryTest.php`, `GameFrameTest.php`, `GamePointsTest.php`, `GameComponentsQueryCountTest.php`: history, game duration, points button and modal, free rule entry, unfinished previous round warning, query count, steps (including with another game on the same bingo).
- `tests/Repository/GameRepositoryTest.php`: team games for the previous round.
- `tests/Controller/Referee/GameHighlightControllerTest.php`: highlights.
- `assets/tests/game_frame_controller.test.ts`: Mercure relay and reconnections.

Not covered: the refusal of the `GameFrame` and `BingoCard` Live actions to a non-referee, the display of square buttons by state, the JS controllers of notes, highlights and history, the height on Full HD on the players' side. Any visible change is checked on screen at https://lethalbingo.localhost, on the referee and player sides, including at 375 px.

---

## 9. Summary

- Public page through a unique link; the server filters what each person sees, every mutation is protected by the role.
- Before the start as during the game, players see the 7 always-visible squares and those revealed by the referee; after the stop, everything.
- Only the referee's stop ends the game and reveals everything; the countdown at zero ends nothing.
- A validated but still masked square never betrays its validation to players.
- Reset erases squares, history, highlights and free rule values, never the referee's notes.
- Points (value × coefficient per rule) are recomputed on every display; the referee opens them next to the highlights once the game is over.
- Mercure only carries event names, never game data.
- Time always centered, a single solid button, dark page palette with no hard-coded color, readable at 375 px; on Full HD, the timer and the whole board fit together in 990 px of height on the players' side.
