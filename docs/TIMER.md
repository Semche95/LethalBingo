# Timer specification

Reference document on the expected behavior of the timer.

---

## 1. General principle

The server is the authority on time. Every client (referee and players) runs the same calculation as the server locally, to display a smooth countdown without polling the server continuously.

**Non-negotiable rule: the server time is the only reference.** The client never relies on its machine's clock for the calculation; it estimates the server time from the times the server sent it.

- The server publishes `microtime(true)` (fractional time) in the payload of the Mercure message broadcast on every game mutation (start, stop, pause, resume, time added or removed, square validation, etc.).
- All clients receive this broadcast at the same time and anchor on it.
- On the very first page render (before any broadcast), the Live component (`GameTimer.php`) resolves a `microtime(true)` itself in its `mount()`, so the anchor is never left at an invalid default value (e.g. `0.0`, which would compute from the Unix epoch).
- **There must be no periodic fetch on the client side** to an endpoint such as `/server-time`. The anchor comes from the shared broadcast and from responses already received; an individual request is only made occasionally, to resync after a sleep or a clock jump (see "Resync after a sleep or a skewed clock").

### Estimating the server time on the client

```
estimatedServerTime(ms) = syncedServerTime * 1000 + (performance.now() - clientTimeAtRender)
```

- `syncedServerTime`: the anchor received (seconds, fractional).
- `clientTimeAtRender`: the client instant (`performance.now()` base) that `syncedServerTime` corresponds to.

### Choosing the anchor: the best estimate, never ahead

Every source of server time reaches the client **late**: the time was read on the server, then the render had to finish, the page had to be transmitted and parsed, the controller loaded. An estimate built from one of these sources can therefore only be behind the real server time, never ahead. The best estimate is simply **the most advanced one**.

On every `connect()` and every change of `serverTime` (Live re-render), the controller keeps the maximum of:

1. the current estimate (the previous anchor extrapolated);
2. the `serverTime` received (read during the render, hence already late when it arrives);
3. the estimate drawn from the HTTP responses received by the browser: every response of the application carries a `Server-Timing: app-time;desc="<microtime>"` header set at the last moment before sending (`App\EventListener\ServerTimeHeaderListener`), and the browser notes the arrival instant of each response (`responseStart`, Resource/Navigation Timing API). `send time + (now − arrival)` is only late by the network transit time (`estimateServerTimeFromResponses()` in `game_timer_anchor.ts`).

Without source 3, the anchor of a first render included the rest of the server-side page render, the parsing and the lazy loading of the controller: ≈ 70 ms of delay measured on the referee side and up to 300 ms on the player side in dev, more on a real network. The maximum also guarantees that the anchor never goes backwards, which keeps the display from oscillating between two seconds.

The browser only keeps a limited list of received responses (≈ 250) and silently stops recording once it is full, which Vite reaches quickly in dev. The `app` controller empties this list as soon as it is full (`resourcetimingbufferfull`) so recent responses stay available. A missing response never skews the estimate (the maximum simply ignores that source), it only makes it less accurate.

Compatibility of source 3: Chrome/Edge 65+, Firefox 61+, Safari 16.4+, and only over HTTPS (or `localhost`). It is absent on an older Safari, behind a proxy that strips the `Server-Timing` header, or with some strict privacy settings (Firefox strict tracking protection, Tor Browser). In all these cases, the timer falls back on sources 1 and 2: a few tens to hundreds of milliseconds of delay, never ahead.

- `performance.now()` is a **monotonic** clock: it does not depend on the machine's system clock, so a local time change does not skew the countdown. However, on most systems it **stops while the computer sleeps**: on wake-up, the estimate is behind by the duration of the sleep (see below).
- The anchor is updated: on the first render, on every Mercure broadcast, and on one-off events (clock jump, return to the tab, network back, Mercure reconnection: see "Resync after a sleep or a skewed clock"). Never through a recurring interval. A locally triggered re-render (reloading the game state after a sleep or a reconnection) carries no `serverTime`. **The entry point that receives `serverTime` must always produce a fresh anchor when no value is provided (falling back on the current server time), and never leave the anchor unchanged in that case.** An anchor that stays frozen when `serverTime` is absent would break the event-driven refresh mechanism described above, and produce a countdown that seems to stop and then resumes late after a tab change.

### Resync after a sleep or a skewed clock

No broadcast necessarily arrives when a computer wakes up: without a resync, the timer would stay behind by the duration of the sleep until the next game event. A client clock running too fast (quartz drift) would never be corrected either, since the anchor never goes backwards on a mere estimate.

The controller then makes **one** `GET /server-time` request (`App\Controller\ServerTimeController`, uncached 204 response, timestamped by `ServerTimeHeaderListener`), only in these cases:

- clock jump detected between two frames: the system clock (`Date.now()`) advanced by more than one second more (or less) than `performance.now()`, a sign of a sleep or a system time change. `Date.now()` is only used for this detection, never for the calculation;
- return to the tab (`visibilitychange` → `visible`);
- network back (`online`).

One request at a time; it is cancelled on `disconnect()`. The client knows the start instant of its request and the arrival instant of the response: the real server time lies between `send + (now − arrival)` and `send + (now − start)` (`estimateServerTimeFromRoundTrip()`). An estimate below the lower bound advances up to it (the sleep case). An estimate **above the upper bound is proven ahead**: this is the only case where the anchor goes backwards, down to the lower bound. The resulting display jump triggers no threshold sound (it is not a natural countdown). On a network failure, nothing changes: the next event tries again.

The time is not enough: during the sleep, the Mercure connection may have died without the browser noticing, and the messages sent in the meantime (pause, stop, validated square…) are lost. The `game--game-frame` controller then reopens the connection and reloads the whole game state (`gameFrameRefresh` emitted locally, without `serverTime`): on a clock jump, when the network is back (`online`), and when the browser reconnects to Mercure by itself after an outage (second `open` of the `EventSource`). The connection is reopened **before** the reload, so no message sent during the reload is lost. Merely returning to the tab does not reload the state: a background tab keeps its Mercure connection active. Detecting the clock jump and the network coming back is done by `game--game-frame` itself (`watchWakeUps()` in `assets/wake_up.ts`, which relies on `watchClientClockJumps()`), not only by the timer: once the game is over, the timer is no longer displayed, and a reset done while the player's computer slept must still reach them.

### Production behind a reverse proxy

In production, the application is served behind a reverse proxy. For the timer to keep its precision:

- **let the `Server-Timing` header through** on responses (default behavior of nginx, Caddy, Traefik, Apache: do not filter or rewrite it);
- **do not cache `/server-time`** (the response already carries `Cache-Control: no-store`);
- **serve the site over HTTPS up to the browser**: the browser only exposes `Server-Timing` in a secure context;
- **Mercure**: do not buffer the stream (nginx: `proxy_buffering off` on `/.well-known/mercure`) and keep a read timeout higher than the hub's heartbeat. Every connection drop causes a full reload of the game state on all clients.

Check after deployment: `curl -sI https://<domain>/server-time | grep -i server-timing` must print `app-time;desc="…"`. Without this header, the timer keeps working but falls back on sources 1 and 2 (less accurate), and the resync after a sleep no longer happens.

---

## 2. Remaining time calculation, precision and PHP/TS parity

The remaining time is only computed in TS (`calculateRemainingSeconds()` in `game_timer_math.ts`), for display: the server only sends `countdownZeroAt` and `pausedRemainingSeconds`. PHP only needs to know whether the countdown has reached zero: `GameTimerService::isTimeUp()`, which is authoritative, then refuses the pause. Its TS replica, `isTimeUp()` in `game_timer_math.ts`, hides the pause button. **Both must give exactly the same result for a given instant, at any fraction of a second.** Otherwise, the pause button would stay displayed while the server refuses the pause, or the other way round.

The game does not store an elapsed time to recompute from `startedAt`, but the time at which the countdown reaches zero:

- `countdownZeroAt`: time at which the countdown reaches zero, set while the game is running, `null` when paused;
- `pausedRemainingSeconds`: remaining time frozen during a pause.

Remaining time of a game in progress: when paused, `pausedRemainingSeconds`; when running, `max(0, countdownZeroAt − now)`. **The remaining time is never negative.** A game not started displays its countdown duration (`countdownDurationSeconds`, chosen by the referee, 1 h 30 by default), a stopped game `0`.

The whole calculation chain keeps sub-second precision to the end and only applies rounding (`ceil`) once, at the very end, never on intermediate values. If the calculation truncated a timestamp to the whole second before the subtraction, the result could differ by one second depending on the exact fraction of the instant considered.

**A single direct subtraction: `countdownZeroAt − estimated server time`**, never two large gaps computed separately against the same reference and then recombined (for example `(countdownZeroAt − startedAt) − (now − startedAt)`). Subtracting two nearly equal large floating-point numbers amplifies the relative rounding error on what is left, which can flip the final rounding from one evaluation to the next when the result falls exactly on a second boundary, producing a visible oscillation of the display. When paused, there is no subtraction at all: the frozen value cannot oscillate.

`countdownZeroAt` is stored to the microsecond (`TIMESTAMP(6)`, Doctrine type `datetime_micro_immutable`: `App\Doctrine\DateTimeMicroImmutableType`, read back as such by `MicrosecondSchemaManagerFactory`). Doctrine's default date type truncates to the second: the referee, rendered with the value kept in memory after their action, and the players, who read it back from the database, would display up to one second of difference.

`countdownZeroAt` is saved **one microsecond earlier** than the computed instant (`GameTimerService::countdownZeroAt()`). Rounded to the microsecond then read back as a floating-point number, the exact instant could give a remaining time very slightly above the target value, which the final rounding (`ceil`) would turn into one second too many: adding `1:00` from zero would display `00:01:01` instead of `00:01:00`.

### Parity test: how to verify it properly

A parity test must call **the real production functions** on both sides (`GameTimerService::isTimeUp()` in PHP, `isTimeUp()` in TS), never a local reimplementation of the other language's algorithm written by hand in the test. A test that compares two reimplementations with each other proves nothing about the real code. The method that works: a data fixture (`tests/fixtures/game_timer_parity.json`) generated once from the real TS function (a set of instants at various fractions of a second just before, exactly at and after zero, not started, stopped, running and paused cases), committed, then consumed by both test suites to check that each language's production code produces the fixture's values.

---

## 3. Actions on time

`startedAt` marks the start of the game: it is only modified when the game is started (`start()`) and when it is reset (`reset()`). `finishedAt` marks the stop of the game by the referee: besides these same two actions, it is also modified when the game is stopped (`stop()`), without affecting `startedAt`. No other action, including the referee's manual time adjustment, touches either of these two fields.

`GameTimerService` is the only authority on these rules. Every action starts from the current remaining time, at sub-second precision (never from the displayed `HH:MM:SS` or from a whole number of seconds):

- **Start** (`start()`): `countdownZeroAt = now + countdownDurationSeconds`. **Reset** (`reset()`): everything goes back to zero.
- **Pause**: `pausedRemainingSeconds = current remaining time`, `countdownZeroAt = null`.
- **Resume**: `countdownZeroAt = now + pausedRemainingSeconds`.
- **Adding / removing a duration** (entered by the referee) **and direct setting** (`DEBUG_TIMER` buttons): start from the current remaining time (0 at minimum), apply the effect, never below 0, then recompute `countdownZeroAt` (or `pausedRemainingSeconds` when paused).
- **Stop**: `finishedAt = min(now, countdownZeroAt)` if the game is running, now otherwise.

Timer controls (`GameTimer.html.twig`), displayed only while a game is in progress (started and not yet stopped):

- **referee** (`ROLE_REFEREE`): "Adjust the time", which opens a duration field (`min:s` or minutes alone, completed with `:00` when leaving the field, `1:00` by default, the last value entered being kept) and its "Remove" and "Add" buttons; an invalid or zero entry does not change the time and is reported under the field. The panel stays open until a click outside or Escape. Then pause or resume depending on the state of the game (only one of the two buttons at a time);
- **administrator** (`ROLE_ADMIN`), only if the `DEBUG_TIMER` environment variable is `true` (`false` by default, including in production): buttons that set the remaining time directly to `00:20:03`, `00:10:03`, `00:05:03`, `00:03:03`, `00:01:03` and `00:00:03`, placed just before each alert threshold to test them without waiting;
- **players**: no controls, only the remaining time, the pause badge and the sound activation button.

Each action is also protected on the server side by the same role (`#[IsGranted]` on the `LiveAction`s of `GameTimer.php`) and does nothing if the game is not in progress.

Example: the countdown has been at zero for 5 minutes. Adding `1:00` starts from a remaining time of `0`, not `−300s`: exact result, `00:01:00`, whatever the time spent at zero and whatever the actions that came before.

### Reaching zero: the countdown stops, the game goes on

**Time reaching zero never ends the game**: stopping the game reveals all squares to the players, which only the referee decides with the stop button. At zero, the game stays in progress and the referee can still add time (adding a duration, direct setting) to extend it.

The countdown itself stops at zero: the time spent at zero is neither game time nor a pause.

- The display stays at `00:00:00`; pausing is refused. On the server side, the only check is `GameTimerService::isTimeUp()`: running game with `countdownZeroAt` in the past, or paused with `pausedRemainingSeconds <= 0`. On the client side, the pause button is hidden as soon as the computed remaining time is 0.
- Revealing, validating and invalidating a square, and marking a highlight, remain allowed: the game is not over until the referee stops it.
- The elapsed time of a highlight is `markedAt − startedAt`: it counts pauses and the time spent at zero, since recording continues.
- A game stopped when its time has run out is dated (`finishedAt`) at the moment the countdown reached zero, not at the moment of the click on stop.

Sections 2 to 5 describe the countdown. A game without a time limit displays a stopwatch, described in section 8.

---

## 4. Display loop

- The rendering of `HH:MM:SS` is driven by `requestAnimationFrame`, not by `setInterval`. Two independent `setInterval`s on two different machines do not have the same phase: their ticks fall at different instants, which can produce a visible display gap (up to 500 ms) between the referee and a player at the precise moment the displayed digit changes. `requestAnimationFrame` eliminates this phase shift because there is no phase left to desynchronize: every client checks continuously (~60 times/second) and reacts as soon as possible.
- The DOM is only rewritten when the displayed text actually changes (comparison with the current content of `textContent`, not only with a value cached on the JS side), not on every frame.
- **A single writer for the element displaying the time.** Computing and writing the displayed `HH:MM:SS` is exclusively the client's responsibility. The Live component must never write a computed value into this element during a re-render (whether through the initial Twig render of an already formatted text, or through any other way). The Live re-render remains necessary to refresh the time anchor and the other state fields, but the time display element itself must be excluded from the Live morph (for example via `data-live-ignore`), to prevent two distinct calculations, made at two instants or with two slightly different anchors, from fighting over the writing of the same element and producing a visible oscillation between two adjacent values.
- **"PAUSED" badge**: displayed to the right of the remaining time during a pause, for the referee as for the players, and hidden as soon as the game resumes. Like the time, it is updated by the client on every frame from the game state. It is placed out of the flow, like the icon to the left of the time: neither shifts the time, which stays centered (layout: `docs/GAME.md`, section 7).

---

## 5. Threshold alerts, expected behavior (exact specification)

Two distinct mechanisms, not to be implemented the same way.

### Color: a pure function of the current remaining time

The displayed color is neither a one-off event nor a window scheduled in time (no timer, no stored state, no trigger moment to remember). It is a pure function of the current remaining time, recomputed at every instant from its present value alone:

- **Warning** color: displayed if and only if the current remaining time is within the 5 seconds following (strictly below) a multiple of 10 minutes. The game duration is arbitrary (1 h, 3 h, etc.): the rule applies to every multiple of 10 remaining minutes, not to a fixed list of steps. **The only exception: the multiple equal to the game duration** (`60:00` for 1 h) triggers neither color nor sound, since it corresponds to the start and not to elapsing time.
- **Danger** color: displayed if and only if the current remaining time is within the 5 seconds following (strictly below) 5 minutes or 3 minutes.
- **Continuous danger** color: displayed as soon as the remaining time drops strictly below 60 seconds. Unlike the two previous cases, it is not limited to a 5-second window. **The 1-minute threshold has no separate 5-second flash**: dropping below 60 seconds switches directly to this continuous mode, which takes over without interruption, including when the remaining time stays at zero.
- **No color** before the start, during a pause and once the game is stopped (`finishedAt` set). On resume, the color reappears by itself if the remaining time is within an alert window.

The color comes with a blinking (class `animate-pulse`, with `text-warning` or `text-danger`) that lasts as long as it does.

Because this condition only depends on the remaining time at the present instant, it needs no explicit update on a mutation: natural countdown, adding or removing a duration, adjusting to a specific value (debug buttons), pause, resume, or any other future action that would change the remaining time are all covered automatically, in any order and any combination, simply by recomputing the condition on every frame from the remaining time of the moment. No specific rule to write per type of mutation or per sequence of mutations.

### Sound: a one-off event, triggered once per crossing

The sound is triggered only once, at the precise moment the remaining time crosses a threshold downwards (goes from a value at or above the threshold to a value below it), for each of the following thresholds: every multiple of 10 minutes, 5 minutes, 3 minutes, 1 minute, and zero. The sound played at zero is different from the others (an end sound, not a repetition of the beep), but it follows the same detection mechanism as the other thresholds.

**The sound is only triggered when a threshold is crossed by the natural countdown (the normal flow of time). A crossing caused by a manual adjustment by the referee (adding or removing a duration, direct setting to a specific value) must never trigger the sound, even if it passes through one or more thresholds on the way.** The color is not concerned by this distinction: it keeps reflecting only the current value of the remaining time, whatever the origin of the mutation that brought it there.

This distinction only concerns triggering the sound, not updating the comparison reference described below: this reference keeps resynchronizing on every evaluation, including those that follow a manual adjustment, so that a later crossing by the natural countdown is still correctly detected. In other words, a manual adjustment must stay silent while keeping the reference up to date, it must not be ignored by the detection mechanism.

This detection compares the current remaining time with its value at the last evaluation. This reference must be resynchronized on every mutation of the game time, whatever its origin (natural countdown, adding or removing a duration, adjusting to a specific value, pause, resume, or any other future action): if a single mutation path does not feed this reference, the detection can silently go out of tune for all the following mutations, even long afterwards. An adjustment that raises the remaining time back above an already crossed threshold must not trigger the sound again in the other direction: the alerts warn that little time is left, not the opposite.

**A referee action is a single observable change.** The sound detection compares the remaining time observed before the action with its final value, once the action is applied. Each action recomputes the remaining time in one go from its current value (section 3), never going through a negative value: there is no intermediate state, such as a transient passage through zero, that could wrongly trigger the end sound.

The only state to keep between two evaluations is the remaining time value observed at the previous evaluation, nothing more. No set of "already signaled" thresholds and no per-threshold boolean flag must be stored separately from this value: such a state, once marked, risks never being reset correctly for all possible mutation paths, which prevents a threshold crossed once from triggering the sound again on a later legitimate crossing, even after a long series of mutations in between. Comparing the current value with the previous value alone, updated on every evaluation without exception, is enough to cover all cases without needing any additional state.

### Start sound

When the game starts, a start sound (`start.mp3`, one second: two low beeps then a high one) warns the players that time starts running, for a countdown as for a stopwatch (section 8). It is only played if the page sees the start live, that is when `startedAt` goes from empty to a date on an already open page (`gameStartedAtValueChanged()`):

- **never on page load**: a page opened or reloaded on an already started game stays silent;
- **never late**: the sound is only played if the start is less than 2 seconds old, according to the best known server time (the highest between the `serverTime` of the render and the estimate from section 1). A page that discovers the start after the fact, for example when reloading the state after a sleep, stays silent;
- **even with a hidden page**: unlike thresholds, no sound scheduled in advance can double it.

It follows the same blocking as the other sounds: while the sound is blocked, it is lost.

### Playing the sound

Browsers block any sound until the person has interacted with the page (click, key press). The sounds therefore go through the Web Audio API (`TimerSound`, `game_timer_sound.ts`), which tells whether the sound is still blocked, unlike an `<audio>` tag whose failure only appears when playing, too late. While the sound is blocked, the timer displays a secondary "Enable alert sounds" button (`btn-outline-warning`, marked `data-live-ignore` so Live re-renders do not make it reappear). Any click or key press on the page unblocks the sound and hides the button. An alert triggered while the sound is blocked is lost, it is not replayed later.

**Missing sound.** The sounds are `start.mp3` for the start, `interval.mp3` for the thresholds and `end.mp3` for the end. A sound file that cannot be found (HTTP error response, network) or read (decoding refused) triggers an error in the browser console as soon as the page loads (`console.error` from `TimerSound`, one per file, with its URL and the cause), never silently ignored. It is a technical error: nothing is displayed to the referee or the players. The sound is not critical: this error interrupts neither the timer nor the game, the missing sound is simply skipped, and the countdown, the color and the other sounds keep working.

**Hidden page.** The browser suspends the display loop (`requestAnimationFrame`) when the page is not visible (background tab, minimized window). As soon as the page goes to the background (`visibilitychange`), the sounds of the upcoming thresholds are therefore **scheduled in advance on the audio clock** (`TimerSound.schedule()`), which keeps running with a hidden page, unlike timers and the display loop. `listUpcomingAlerts()` (`game_timer_thresholds.ts`) computes the delay of each threshold from the unrounded remaining time (`calculateExactRemainingSeconds()`), at the exact moment the display drops below the threshold, like `evaluateThresholds()`. The scheduling is redone on every change of the countdown while the page is hidden (pause, resume, adding or removing a duration, Mercure broadcast, server resync) and cancelled if the game is paused or over. Meanwhile, the display loop plays no sound, to avoid duplicates. On return to the page, the scheduling is cancelled and the detection reference resynchronized without sound: a threshold crossed during the absence has already sounded on time and is not replayed late. Verified by simulating a hidden page (gap between the beep and the threshold crossing: 1 ms on Chromium, 10 ms on Firefox); the real case (fullscreen game, minimized window) remains to be confirmed by hand, see section 6.

---

## 6. Reliability of the automated tests on this component

A fully green test suite is not sufficient proof that the timer really works. Validating a change on this component goes through a manual check in a real browser (two windows for the referee/player sync, page reload), regardless of the number of automated tests that pass.

### Browser check (Playwright)

Measuring the gap: do a `fetch('/server-time')`, read the send time in `Server-Timing`, and compare the controller's `getCurrentServerTime()` (reachable via `window.$$stimulusApp$$.getControllerForElementAndIdentifier()`) with `send + (now − arrival)`. Scenarios to replay, referee and player in two separate contexts:

- page opening, start, adding time, pause/resume, reload, Turbo navigation: a gap of a few milliseconds expected;
- simulated sleep: move the anchor back (`syncedServerTime -= 60`) then make `Date.now()` jump by 60 s → a single `/server-time` request, gap brought back to a few milliseconds;
- clock ahead: move the anchor forward by 5 s then emit `visibilitychange` → the anchor goes back, gap brought back to a few milliseconds;
- idle: no `/server-time` request without an event;
- missed message: make the player's connection deaf (`es.onmessage = null`), pause on the referee side, then simulate the wake-up → the player displays the pause at the same second as the referee, on a new connection that receives the next action.

- game stopped then reset during the player's sleep → on wake-up, the player sees the reset game;
- sound: on a page opened without interaction, the "Enable alert sounds" button is visible and the audio context `suspended`; after a click anywhere, the button disappears, the context goes to `running` and a sound can be played; a Live re-render does not make the button reappear.
- missing sound: block a sound URL (for example `**/assets/sounds/interval.mp3` returning 404) then open the page → a single console error naming the file, no message on screen, the countdown, the color and the other sounds keep working.

Validated on Chromium and Firefox 156 (gaps from 0 to 6 ms). The sleep is simulated (jump of `Date.now()`), which is considered sufficient.

**To do: test on Safari** (16.4 minimum for reading `Server-Timing`, on Mac or iPhone), which has never been verified yet: timer gap, resync when returning to the tab, sound activation button.

### Manual check: sound when the browser is hidden

Playwright always keeps pages visible, so this test is done by hand, on the machine that will be used to play:

1. In a normally opened browser, open the player page of a game and click once on the page (the sound activation button must disappear).
2. On the referee side, start the game then bring the remaining time down to about 10 min 30 s by removing the desired duration with "Adjust the time" (or `00:10:03` with `DEBUG_TIMER`).
3. Launch the game in fullscreen over the browser, then wait for 10:00 to pass.
4. The beep must sound on time, and nothing must replay when returning to the browser.
5. Repeat with the browser minimized, then with the game page in a background tab.

Sound detection (section 5) must be tested with chained sequences of mutations, not only isolated cases: combine in an arbitrary order natural countdowns, additions, removals and direct adjustments to a specific value, and check that a threshold crossed naturally later in the game still correctly triggers the sound, even after a sequence of mutations that temporarily brought it closer then moved it away. A test that only covers isolated mutations (a single addition or a single removal) is not enough to guarantee this behavior. The color, being a pure function of the current remaining time, does not need this kind of sequence test: it is enough to check that it is correct for each remaining time value tested in isolation.

---

## 7. Summary

- The server is the authority on time; the rest of the specification follows from it.
- Anchor = the most advanced of the available estimates (current anchor, `serverTime` of the Mercure broadcast or of the first render, `Server-Timing` header of received responses), all necessarily late: it never goes backwards unless a `/server-time` request proves the client clock is ahead. No periodic fetch: a one-off request only after a sleep, a clock jump, a return to the tab or the network coming back.
- After a sleep, a network outage or a Mercure reconnection, the connection is reopened and the whole game state reloaded, to catch up on missed messages.
- `performance.now()` for local extrapolation, not `Date.now()` (which is only used to detect a clock jump).
- `requestAnimationFrame` for the display loop, not `setInterval`.
- Remaining time computed from the time at which the countdown reaches zero (`countdownZeroAt`, stored to the microsecond) when the game is running, from `pausedRemainingSeconds` when paused; never negative.
- Sub-second precision calculation from end to end, a single subtraction (`countdownZeroAt − estimated server time`), a single final rounding. Passing to zero identical in PHP and TS (`isTimeUp()`, verified by a shared fixture, not by cross-reimplementation in the tests).
- `startedAt` only changes when the game is started and reset; `finishedAt` also changes when the game is stopped, without affecting `startedAt`.
- Pause, resume, adding or removing a duration and direct setting start from the current remaining time (0 at minimum) and recompute `countdownZeroAt` (or `pausedRemainingSeconds` when paused), never below 0 (`GameTimerService`, the only authority).
- Time reaching zero does not end the game (stopping reveals all squares): the countdown stops at zero, pausing is refused (`isTimeUp()`), the referee can add time back, act on squares (reveal, validate, invalidate) and mark highlights. Highlights are dated from `startedAt`, pauses and time spent at zero included, and a game stopped at zero is dated at the moment it reached zero.
- Threshold color: pure function of the current remaining time (no state or timer), displayed when the remaining time is within the 5 seconds following a threshold (10 min, 5 min, 3 min); from 60 seconds, switches to continuous danger without a separate flash, including at zero; never on the total game duration; no color before the start, during a pause or once the game is stopped.
- Threshold sound: one-off event triggered only by the natural countdown, never by a manual adjustment by the referee (adding or removing a duration, direct setting) even if it passes through a threshold; the comparison reference, however, resynchronizes on every evaluation whatever its origin, including manual adjustments, to stay reliable on the following natural crossings. A distinct end sound is triggered once when reaching zero (only by natural countdown, same rule). A referee action is only compared once, before and after.
- Threshold specification: every multiple of 10 remaining minutes → warning; 5/3 min → danger (5 s flash); 1 min → direct switch to continuous danger (section 5).
- Start sound on start, for a countdown as for a stopwatch, only on a page that sees the start live (neither on load, nor more than 2 s after the start).
- Sounds via Web Audio: "Enable alert sounds" button while the browser blocks sound, unblocked by any interaction with the page. Missing sound: console error only, the timer keeps going. Hidden page: sounds scheduled in advance on the audio clock, no late beep on return (section 5).
- Any fix on this component is validated in a real browser. Safari remains to be tested.
- Game without a time limit: stopwatch of the elapsed time, pauses deducted, with its own fields (`pausedAt`, `pausedDurationSeconds`), without alert, sound or adjustment (section 8).

---

## 8. Game without a time limit: the stopwatch

The referee chooses the timer mode in the game form, as long as the game has not started: "Limit the time" checkbox and a duration in two fields, hours (0 to 99) and minutes (0 to 59), 1 h 30 by default and 99 h 59 min at most. An empty field counts as 0, a zero duration is refused. Buttons offer the usual durations (0h30, 1h, 1h30, 2h, 2h30, 3h): a click fills both fields and ticks the checkbox. The mode is stored in `timerMode` (`TimerMode` enum):

- `countdown`: the countdown described in sections 2 to 5, which starts from `countdownDurationSeconds`;
- `stopwatch`: a counter of the time elapsed since the start, pauses deducted.

Each field serves only one mode. The stopwatch uses neither `countdownZeroAt`, nor `pausedRemainingSeconds`, nor `countdownDurationSeconds`. It has its own fields:

- `pausedAt`: start of the current pause (to the microsecond), `null` when not paused;
- `pausedDurationSeconds`: total of the finished pauses.

Elapsed time = `end − startedAt − pausedDurationSeconds`, rounded down to the second and never negative. `end` is `pausedAt` when paused, `finishedAt` once the game is stopped, and the estimated server time otherwise (`calculateElapsedSeconds()` in `game_timer_math.ts`). The server time anchor is the same as for the countdown (section 1).

Actions (`GameTimerService`):

- **Start**: `countdownZeroAt` stays `null`.
- **Pause**: `pausedAt = now`. **Resume**: `pausedDurationSeconds += now − pausedAt`, then `pausedAt = null`.
- **Adding / removing a duration and direct setting**: no effect, and not displayed.
- **Stop**: `finishedAt = now`. `isTimeUp()` is always `false`, the pause is never refused.

Display: "Elapsed time" label, no threshold color, no threshold or end sound. The start sound and the sound activation button (section 5) are the same as for the countdown. Pause, resume and highlights (section 3) stay identical.

Once the game is stopped, the timer block is replaced by "Game duration", the elapsed time frozen at the stop (or at the start of the current pause at the stop), computed by `GameTimerService::elapsedSeconds()` with the same formula. A countdown game displays no duration.
