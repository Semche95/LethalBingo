<p align="center">
  <img src="assets/img/logo.png" alt="LethalBingo" width="128" />
</p>

<h1 align="center">LethalBingo</h1>

<p align="center">
  Create, manage and play bingo games in the world of <strong>Lethal Company</strong>.
  <br /><br />
  <a href="https://github.com/Semche95/LethalBingo/actions/workflows/ci.yml"><img src="https://github.com/Semche95/LethalBingo/actions/workflows/ci.yml/badge.svg" alt="CI" /></a>
  <img src="https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&amp;logoColor=white" alt="PHP 8.5" />
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue" alt="License: MIT" /></a>
</p>

<p align="center">
  <a href="#screenshots">Screenshots</a> ·
  <a href="#features">Features</a> ·
  <a href="#tech-stack">Tech Stack</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#security">Security</a> ·
  <a href="#getting-started">Getting Started</a> ·
  <a href="#development">Development</a> ·
  <a href="#project-structure">Project Structure</a> ·
  <a href="#database">Database</a> ·
  <a href="#license">License</a>
</p>

---

## Description

**LethalBingo** is a web application for organizing and playing 5×5 bingo games set in the world of **Lethal Company**. A **referee** runs each game from a dashboard (revealing and validating squares, controlling the timer), while the **players** follow the game on a public page that updates live, without any account.

> [!NOTE]
> LethalBingo is still under active development, so no public demo is available yet. Upcoming work is tracked in [`.backlog/`](.backlog/).
>
> The user interface is available in English and French. English is the default; the language follows the browser's preference, and an EN/FR switcher (remembered in a cookie, for players too) overrides it.

## Screenshots

### Home

<img src="docs/screenshots/homepage.png" alt="Home page of the application" width="600" />

### Player view

The bingo grid as players see it during a game: elapsed time, revealed and validated squares, rules.

<img src="docs/screenshots/player-grid.png" alt="Bingo grid on the player side during a game" width="600" />

### Referee view of a game in progress

The same game seen by the referee: timer controls, stop button, and reveal/validate toggles on every square.

<img src="docs/screenshots/referee-game.png" alt="Referee dashboard during a game in progress" width="600" />

### Referee dashboard

<img src="docs/screenshots/referee-dashboard.png" alt="Referee dashboard" width="600" />

## Features

### Players

- Join a game through its **unique link**, no login required
- Watch the 5×5 board as the referee **reveals and validates squares**, live
- Follow a **countdown timer** that stays identical on every screen, with color changes, animations and sounds as time runs out

### Referee

- **Games**: create, edit, delete, regenerate the player link
- **Live controls**: start, stop or reset a game; reveal, hide, validate or invalidate squares; pause, resume or adjust the timer
- **Steps panel**: remaining squares per category, with quick navigation to each square
- **Notes** saved automatically during the game
- **Highlights**: mark the key moments of a game from the timer bar, with their elapsed time and an optional note, listed read-only once the game is over
- **Bingos**: 5×5 boards organized by season and round, with a square editor, square categories and detection of duplicate or missing squares
- **Teams**: members with a single captain, and search
- **Profile**: account details and password change

## Tech Stack

- **Backend**: PHP 8.5, Symfony 8, Doctrine ORM 3, PostgreSQL 18
- **Frontend**: TypeScript 5, Vite 6, Bootstrap 5 with the Tabler UI kit, Hotwired Turbo and Stimulus, Symfony UX (Live Components, Twig Components, Icons, Autocomplete)
- **Real-time**: Mercure, served by the Caddy module built into FrankenPHP
- **Server**: FrankenPHP, in Docker for development and production
- **Tests and quality**: PHPUnit, Vitest, PHPStan, PHP-CS-Fixer, Rector

## Architecture

```mermaid
flowchart TB
    subgraph Browsers
        J["🎮 Players"]
        A["🎛️ Referee"]
    end

    subgraph Server
        F["FrankenPHP + Caddy + Mercure"]
    end

    DB[("PostgreSQL")]

    J <-- "HTTP / Live Components<br/>SSE (Mercure)" --> F
    A <-- "HTTP / Live Components<br/>SSE (Mercure)" --> F
    F -- "Doctrine ORM" --> DB
```

Each referee action is saved, then broadcast through **Mercure** on the game's own topic (`game/{slug}`). Every open page, the referee's and the players', receives the event and refreshes the affected **Live Components** (board, timer, steps).

The **timer** relies on server time only: each browser recomputes the countdown locally from the times sent by the server, so every screen shows the same value without polling. See [docs/TIMER.md](docs/TIMER.md) for the full specification.

## Security

- Players need no account; the referee area requires a referee account, and the admin role also manages the accounts and the referee groups, and adds timer debug shortcuts
- CSRF protection on login and every mutation, login throttling
- Automatic logout after a period of inactivity
- Content Security Policy and HTTP security headers
- Secrets only in `.env.local`, never committed

See [docs/SECURITY.md](docs/SECURITY.md) for details.

## Getting Started

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) with Docker Compose: PHP, PostgreSQL and the web server all run in containers
- [Node.js](https://nodejs.org/) and [pnpm](https://pnpm.io/): the Vite dev server runs on the host
- [just](https://github.com/casey/just): command runner for the project tasks
- A locally trusted HTTPS certificate for `lethalbingo.localhost`, for example created with [mkcert](https://github.com/FiloSottile/mkcert)

### Installation

1. Clone the repository:

   ```bash
   git clone https://github.com/Semche95/LethalBingo.git
   cd LethalBingo
   ```

2. Put the HTTPS certificate for `lethalbingo.localhost` in `certs/cert.pem` and its key in `certs/cert-key.pem`. With mkcert:

   ```bash
   mkcert -install
   mkcert -cert-file certs/cert.pem -key-file certs/cert-key.pem lethalbingo.localhost
   ```

3. Create a `.env.local` file (never committed) with your secrets, for example generated with `openssl rand -hex 32`:

   ```dotenv
   APP_SECRET=...
   MERCURE_JWT_SECRET=...
   POSTGRES_PASSWORD=...
   DATABASE_URL=postgresql://app:<POSTGRES_PASSWORD>@database:5432/app?serverVersion=16&charset=utf8
   FIXTURES_PASSWORD=...
   ```

   See [docs/SECURITY.md](docs/SECURITY.md) for the role of each secret.

4. Start the containers alone first. On first start, the PHP container installs the Composer dependencies and runs the database migrations.

   ```bash
   just up
   just logs -f php    # wait for "PHP app ready!", then Ctrl+C
   ```

5. Install the JavaScript dependencies (some of them come from the Composer `vendor/` folder, hence the order) and load the demo data:

   ```bash
   pnpm install
   just fixtures
   ```

6. Start the Vite dev server and open <https://lethalbingo.localhost>:

   ```bash
   just dev
   ```

   From now on, `just dev` is enough: it also starts the containers.

The fixtures create three accounts, all using the `FIXTURES_PASSWORD` password: `bracken` (admin, no group), `yippee` (referee, Alpha Company) and `coilhead` (referee, Beta Company).

A demo instance (`DEMO_MODE=true`, nothing saved) loads its own data set with `just demo-fixtures`: see [docs/DEMO.md](docs/DEMO.md).

## Development

### Common Commands

Run `just` to list every available recipe.

| Command | Description |
|---|---|
| `just dev` | Starts the containers and the Vite dev server |
| `just up` / `just down` | Starts / stops the containers |
| `just logs` | Shows the container logs |
| `just sh` | Opens a shell in the PHP container |
| `just sf <cmd>` | Runs a Symfony console command |
| `just composer <cmd>` | Runs a Composer command |
| `just diff` | Generates a migration from the entity changes |
| `just migrate` | Applies the migrations |
| `just fixtures [fr]` | Resets the database with the development data (English, or French with `fr`) |
| `just demo-fixtures [fr]` | Resets the database with the data set of the demo instance (English, or French with `fr`) |
| `just sql "<query>"` | Runs a SQL query |
| `just cc` | Clears the Symfony cache |

### Tests and Code Quality

| Command | Description |
|---|---|
| `just test` | PHPUnit tests |
| `just sf lint:container` | Checks the service container configuration |
| `pnpm test` | Vitest tests for the TypeScript code |
| `just phpstan` | PHPStan static analysis (level 6) |
| `just cs` / `just cs-fix` | Checks / fixes the code style with PHP-CS-Fixer |
| `just rector` / `just rector-fix` | Checks / applies Rector upgrades (PHP 8.5 syntax, deprecations) |

Before each commit, `just test`, `just sf lint:container`, `just phpstan`, `just cs` and `just rector` must pass. The GitHub CI runs PHPUnit, PHPStan, PHP-CS-Fixer, Rector and Vitest on every push to `main` and on pull requests.

### Tasks

Tasks (completed and upcoming) are managed with [Backlog.md](https://github.com/MrLesk/Backlog.md) in the [`.backlog/`](.backlog/) folder. Run `pnpm exec backlog board` to display the Kanban board, or `pnpm exec backlog browser` for the web interface.

## Project Structure

```
src/
├── Controller/              # HTTP controllers
│   └── Referee/             # Referee area
├── DataFixtures/            # Development and demo data
├── Dql/                     # Custom DQL functions
├── Dto/                     # Form data objects
├── Entity/                  # Doctrine entities
├── EventListener/           # Security headers, session inactivity, server time, demo transaction
├── Form/                    # Form types
├── Repository/              # Doctrine repositories
├── Service/                 # Business logic
├── Twig/Components/         # Live Components
└── Validator/               # Custom validation constraints

templates/                   # Twig templates (components/ for the Live Components)
assets/
├── app.css                  # Stylesheet entry point, imports only
├── styles/                  # Styles, one file per topic (components/, pages/, bingo/, game/)
├── controllers/             # Stimulus controllers
├── tests/                   # Vitest tests
└── icons/, img/, sounds/    # Icons, images, GIFs and timer sounds
tests/                       # PHPUnit tests, mirroring src/
docs/                        # Security guide and timer specification
```

## Database

```mermaid
erDiagram
    RefereeGroup {
        int id PK
        string name UK
    }
    User {
        int id PK
        string username UK
        json roles
        string password
        int referee_group_id FK
    }
    Team {
        int id PK
        string name
        int referee_group_id FK
    }
    TeamMember {
        int id PK
        string name
        bool captain
        int team_id FK
    }
    GameRound {
        int id PK
        int number
        int season
        int referee_group_id FK
    }
    Game {
        int id PK
        string slug UK
        int team_id FK
        int round_id FK
        int referee_group_id FK
        datetime startedAt
        datetime finishedAt
        text notes
        bool isPaused
        datetime countdownZeroAt
        float pausedRemainingSeconds
        string timerMode
        int countdownDurationSeconds
        datetime pausedAt
        float pausedDurationSeconds
    }
    BingoSquareCategory {
        int id PK
        text label UK
        int position
    }
    BingoSquare {
        int id PK
        text label
        int row
        int col
        bool visible
        int round_id FK
        int category_id FK
    }
    BingoSquareRevealed {
        int id PK
        int game_id FK
        int bingo_square_id FK
        datetime revealedAt
    }
    BingoSquareValidated {
        int id PK
        int game_id FK
        int bingo_square_id FK
        datetime validatedAt
    }
    GameSquareAction {
        int id PK
        int game_id FK
        int bingo_square_id FK
        string type
        datetime occurredAt
    }
    GameHighlight {
        int id PK
        int game_id FK
        datetime markedAt
        int elapsedSeconds
        text note
    }
    Rule {
        int id PK
        string computedMeasure
        string measure
        int coefficient
        int referee_group_id FK
    }

    RefereeGroup |o--o{ User : "groups"
    RefereeGroup ||--o{ Team : "owns"
    RefereeGroup ||--o{ GameRound : "owns"
    RefereeGroup ||--o{ Game : "owns"
    RefereeGroup ||--o{ Rule : "owns"

    Team ||--o{ TeamMember : "has members"
    Team ||--o{ Game : "plays"
    GameRound ||--o{ Game : "played as"
    GameRound ||--o{ BingoSquare : "contains"
    BingoSquareCategory |o--o{ BingoSquare : "categorizes"
    Game ||--o{ BingoSquareRevealed : "reveals"
    BingoSquare ||--o{ BingoSquareRevealed : "revealed in"
    Game ||--o{ BingoSquareValidated : "validates"
    BingoSquare ||--o{ BingoSquareValidated : "validated in"
    Game ||--o{ GameSquareAction : "records"
    BingoSquare ||--o{ GameSquareAction : "acted on in"
    Game ||--o{ GameHighlight : "highlights"
    GameRound }o--o{ Rule : "applies"
```

- `RefereeGroup` splits the referees: teams, bingos (`GameRound`), games and rules belong to a group, and a referee only sees those of their own group; a game is in the group of its team and of its bingo
- `User` holds the referee and admin accounts: a referee belongs to exactly one group, an administrator to none
- `Team.name` is unique within a group, as is `Rule.computedMeasure`: each group has its own set of computed rules
- `Rule` holds the scoring rules of a group: `computedMeasure` is set for a rule the application computes, `measure` for a free rule the referee fills in; each round applies the rules of its group the referee chooses in its form (`game_round_rule` join table), and a deleted rule leaves the rounds

## License

The source code of this project is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.

Some files are third-party works and are **not** covered by the MIT License: the Lethal Company logo and favicons, GIF images, some sounds and icons. See [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) for their owners and licenses.

Lethal Company is a game developed by Zeekerss. LethalBingo is an unofficial fan project, not affiliated with or endorsed by Zeekerss.
