# COVID (Laravel + Sail + Filament)

## Project Snapshot

-   Laravel 10 backend running inside Docker via Sail, with PHP 8.2, MySQL, Redis, and Mailpit ready out of the box.
-   Filament 3 powers the admin UI (reachable at `/admin` once an admin user exists).
-   Vite handles the front-end asset pipeline; Axios is available for HTTP requests.
-   PHPUnit, Pest-style helpers, and Laravel Pint are already included for tests and styling.

## Prerequisites

-   **Docker** + **Docker Compose** (Docker Desktop on macOS/Windows, Docker Engine on Linux). This project relies entirely on Sail containers, so no local PHP/MySQL installs are required.
-   **Node.js 18+ and npm** for the Vite dev server and build (Node 18 is required by Vite 5).
-   **Composer 2** on the host, only for the initial dependency install. After that all PHP commands run through Sail.
-   Optional: add `alias sail="./vendor/bin/sail"` to your shell config for shorter commands.

## First-Time Setup

1. **Clone the repository**
    ```bash
    git clone <repo-url>
    cd covid
    ```
2. **Copy the environment file**
    ```bash
    cp .env.example .env
    ```
    Update any values you already know (e.g., `APP_NAME`, `APP_URL`). For local Sail usage you can keep the defaults; Sail will network containers for you.
3. **Install PHP dependencies on the host**
    ```bash
    composer install
    ```
4. **Install front-end dependencies**
    ```bash
    npm install
    ```
5. **Build and start the Sail containers**
    ```bash
    ./vendor/bin/sail up -d
    ```
    The first run builds the PHP image and can take a few minutes. Once it finishes, Sail exposes the app at `http://localhost` and Mailpit at `http://localhost:8025`.
6. **Generate the Laravel app key (inside Sail)**
    ```bash
    ./vendor/bin/sail artisan key:generate
    ```
7. **Run database migrations**
    ```bash
    ./vendor/bin/sail artisan migrate
    ```
    Rerun with `--seed` later when seeders exist, or use `migrate:fresh --seed` to rebuild a local database.
8. **Create a Filament admin user**
   Filament will prompt for name, email, and password:
    ```bash
    ./vendor/bin/sail artisan make:filament-user
    ```

## Daily Development Workflow

1. **Start services**
    ```bash
    ./vendor/bin/sail up -d
    ```
    Use `sail down` to stop containers and `sail down -v` to also remove volumes when you need a clean database.
2. **Run migrations when schema changes land**
    ```bash
    ./vendor/bin/sail artisan migrate
    ```
3. **Serve assets via Vite** (optional hot module reload)
    ```bash
    ./vendor/bin/sail npm run dev
    ```
    Keep this running in a separate terminal. For production builds run `./vendor/bin/sail npm run build`.
4. **Visit the app** at `http://localhost` and the Filament admin at `http://localhost/admin`. Log in with the Filament user you created earlier.

## Useful Commands

-   `./vendor/bin/sail artisan test` – run the full PHPUnit test suite inside the containers.
-   `./vendor/bin/sail artisan migrate:fresh --seed` – rebuild the database from scratch (handy while iterating on migrations).
-   `./vendor/bin/sail artisan tinker` – open Laravel Tinker inside Sail.
-   `./vendor/bin/sail shell` – drop into the PHP container for debugging.
-   `./vendor/bin/sail npm run build` – generate production-ready frontend assets.

## Troubleshooting Cheatsheet

-   **Vendor/bin/sail not found** – ensure `composer install` ran successfully; the Sail binary lives at `vendor/bin/sail`.
-   **Port already in use** – stop any other services occupying ports 80, 3306, 6379, or 8025. You can customize exposed ports by editing `docker/compose.yml` if needed.
-   **Migrations fail to connect to MySQL** – confirm the containers are running (`docker ps`) and the `.env` `DB_HOST` is set to `mysql` (Sail’s internal host) instead of `127.0.0.1`.
-   **File permission issues on Linux** – run `./vendor/bin/sail artisan storage:link` and consider adding your UID/GID in `docker-compose.yml` if you see repeated permission warnings.

## Next Steps for Contributors

-   Browse the domain models in `app/Models` to understand `MedicalStaff`, `Patient`, and related Filament resources.
-   Review `routes/web.php` and any Filament resource definitions under `app/Filament` to see how the UI is assembled.
-   Before pushing changes, run `./vendor/bin/sail artisan test` and (optionally) `./vendor/bin/sail npm run build` to ensure both the backend and frontend stay healthy.

That’s it—once Sail is up and the migrations have run, you’re at the same baseline environment as the current maintainer. Ping in chat if you hit any Docker-specific issues; they’re usually solved by recreating containers with `./vendor/bin/sail down -v && ./vendor/bin/sail up -d`.
