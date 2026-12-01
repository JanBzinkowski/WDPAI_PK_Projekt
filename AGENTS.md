# AGENTS.md — Single Source of Truth dla agentów AI

> Ten plik jest **głównym źródłem prawdy** o projekcie dla każdego agenta AI (Antigravity, Copilot, Claude, Cursor itp.).
> Przeczytaj go **w całości przed rozpoczęciem pracy** i **zaktualizuj go po jej zakończeniu**.

---

## 🔁 OBOWIĄZKOWY PROMPT DLA AGENTA (czytaj przy każdym zadaniu)

```text
Po każdej zmianie w projekcie MUSISZ zaktualizować AGENTS.md:
1. Dodałeś / usunąłeś / przeniosłeś plik lub katalog  -> zaktualizuj sekcję "Struktura projektu".
2. Dodałeś trasę                                      -> dopisz ją do tabeli "Routing".
3. Dodałeś tabelę / kolumnę / FK / widok / trigger     -> zaktualizuj "Baza danych" (i ERD w README.md).
4. Zaimplementowałeś funkcjonalność                    -> dopisz wiersz w "Rejestr zaimplementowanych funkcjonalności"
                                                         i zmień status kryterium w "Checklista kryteriów".
5. Dodałeś zmienną środowiskową                        -> dopisz ją do "Zmienne środowiskowe" ORAZ do .env.example.
6. Dodałeś klucz tłumaczenia / nową usługę / komendę   -> zaktualizuj odpowiednią sekcję.
7. Proponując commit                                   -> użyj formatu z sekcji "Konwencja commitów"
                                                         ([NR TASKA] prefiks: opis).
Nie usuwaj cudzych wpisów. Wpisy dopisuj w formacie istniejących tabel. Data w formacie DD-MM-RRRR.
```

---

## 1. Opis projektu

- **Typ:** aplikacja webowa (projekt zaliczeniowy WDPAI).
- **Temat:** Aplikacja do powtarzania fiszek oparta o ststem leitnera – uzupełnić (w konfiguracji PHP występuje nazwa `mealplanner`).
- **Stos:** PHP 8.3 (FPM, bez frameworka) · Nginx · PostgreSQL 16 · Vanilla JS (Fetch API) · CSS · Docker Compose · Mailpit · pgAdmin.

## 2. Warunek konieczny: OBIEKTOWOŚĆ BACKENDU ⚠️

Każdy kod backendu **musi** być obiektowy. Zasady, których agent nie może łamać:

1. `declare(strict_types=1);` w każdym pliku PHP.
2. Pełne typowanie: parametry, typy zwracane, właściwości (`private`/`protected`/`readonly`).
3. **Kod proceduralny tylko w punkcie wejścia** (`public/index.php`), konfiguracji i skryptach CLI (cron) — i tam wyłącznie wywołuje obiekty.
4. Podział odpowiedzialności (warstwy, zależności tylko w dół):
   ```
   Router -> Controller -> Service -> Repository (interfejs) -> Database (PDO)
                 |                          |
               View                       Model / Entity
   ```
   - **Controller** — obsługa żądania, walidacja wejścia, wybór widoku / JSON. **Bez SQL i bez HTML.**
   - **Service** — logika biznesowa.
   - **Repository** — jedyne miejsce z SQL; zapytania wyłącznie parametryzowane (PDO prepared statements); mapuje wiersze na obiekty modelu.
   - **Model/Entity** — klasy z enkapsulacją (prywatne pola, gettery, enumy np. `enum Role: string`).
   - **View** — szablony `*.html.php`, wyjście zawsze przez `htmlspecialchars` (helper `e()`).
5. Współpraca przez **interfejsy** (`interface XRepositoryInterface`), wstrzykiwanie zależności przez konstruktor.
6. Kontrolery dziedziczą po `AppController`; klasy końcowe oznaczaj `final`.
7. Błędy: wyjątki (własne klasy, np. `NotFoundException`, `ValidationException`) → kontrolowane odpowiedzi 400/401/403/404/500.
8. Brak duplikacji (DRY): wspólne zapytania, walidacje, fragmenty HTML wydzielaj.
9. Sekrety wyłącznie z `getenv()` / `.env` — nigdy w kodzie.

## 3. Struktura projektu

> Aktualizuj po każdej zmianie plików. Zaznacz `(planowane)` dla elementów jeszcze nieistniejących.

```
my-app/
├── .agents/                      # konfiguracja i procedury agentów AI
│   └── skills/                   # katalog ze skillami
│       ├── wdpai-architecture/SKILL.md
│       ├── wdpai-database/SKILL.md
│       ├── wdpai-frontend/SKILL.md
│       └── wdpai-security-auth/SKILL.md
├── AGENTS.md                     # ten plik – SSOT dla agentów AI
├── SKILLS.md                     # indeks i opis skilli oraz procedur technicznych
├── README.md                     # dokumentacja (wymagania z kryterium 1)
├── .gitignore
├── .env.example                  # wzór zmiennych środowiskowych
├── composer.json                 # konfiguracja Composer (PSR-4 App\ -> src/, PHPMailer, PHPUnit)
├── composer.lock                 # zablokowane wersje zależności Composer
├── docker-compose.yaml           # usługi: server, php, db, mailpit, pgadmin-wdpai
├── Routing.php                   # klasa Routing: GET/POST, wzorce, parametry {id} (\d+)
├── docker/
│   ├── db/Dockerfile             # postgres:16-alpine; katalog montowany jako initdb.d
│   ├── nginx/Dockerfile          # nginx:stable-alpine
│   ├── nginx/nginx.conf          # root /app/public, fastcgi -> php:9000
│   └── php/Dockerfile            # php:8.3-fpm-alpine + pdo_pgsql, gd, zip, opcache, composer + instalacja zależności
├── public/                       # document root
│   ├── css/
│   │   └── main.css              # style aplikacji, tokeny Figma MemoSwipe, motywy dark/light, karty, mobile-first
│   ├── images/
│   │   └── figma/                # pobrane lokalnie statyczne ikony SVG i zasoby z projektu Figma
│   ├── js/
│   │   ├── auth-login.js         # walidacja formularza logowania w ES6
│   │   ├── auth-register.js      # walidacja formularza rejestracji w ES6
│   │   ├── deck-detail.js        # dodawanie/edycja/usuwanie fiszek Fetch API w szczegółach zestawu
│   │   ├── decks-index.js        # interakcje widoku Moje Zestawy (panel tworzenia, live filter, menu opcji)
│   │   ├── discover.js           # wyszukiwanie na żywo (Fetch + debounce) publicznych zestawów
│   │   ├── main.js               # główny moduł JS aplikacji (motyw light/dark/system, alerty)
│   │   ├── profile-edit.js       # walidacja i obsługa Fetch formularzy edycji profilu i hasła
│   │   ├── profile.js            # odświeżanie statystyk GET /api/me/stats (loading/error) i obsługa widoku profilu
│   │   └── settings.js           # obsługa Fetch PATCH /api/settings (cel dzienny, motyw, powiadomienia, strefa)
│   ├── index.php                 # punkt wejścia: vendor/autoload.php + rejestracja tras + dispatch
│   └── views/
│       ├── auth/
│       │   ├── login.html.php    # widok logowania mobile zgodny z Figma
│       │   └── register.html.php # widok rejestracji mobile spójny ze stylem Figma
│       ├── profile/
│       │   ├── edit.html.php     # widok Bezpieczeństwo i konto (edycja profilu, avatar i zmiana hasła)
│       │   └── index.html.php    # widok Profil i Ustawienia mobile zgodny z Figma (2:2024)
│       ├── decks/
│       │   ├── discover.html.php # widok Odkrywaj publiczne zestawy z paginacją i sortowaniem
│       │   ├── index.html.php    # widok Moje Zestawy mobile zgodny z Figma (2:223) z paskiem opanowania i stanem pustym
│       │   └── show.html.php     # widok Szczegóły Zestawu mobile zgodny z Figma (2:489) z 5 etapami Leitnera
│       ├── home.html.php
│       ├── layout.html.php       # główny layout z partialami (header, nav, footer) i anty-FOUC
│       ├── not-found.html.php
│       ├── project.html.php
│       ├── projects.html.php
│       ├── errors/               # widoki błędów HTTP (400, 401, 403, 404, 500, error)
│       └── partials/             # wspólne partiale (header, nav, footer)
└── src/
    ├── controllers/
    │   ├── AppController.php     # App\Controller\AppController: abstrakcyjny kontroler bazowy, render()
    │   ├── AuthController.php    # App\Controller\AuthController: logowanie, rejestracja, wylogowanie
    │   ├── DeckController.php    # App\Controller\DeckController: CRUD zestawów fiszek (HTML/JSON)
    │   ├── DefaultController.php # App\Controller\DefaultController: index, notFound
    │   ├── DiscoverController.php # App\Controller\DiscoverController: odkrywanie publicznych zestawów, API live search i start nauki
    │   ├── FlashcardController.php # App\Controller\FlashcardController: dodawanie, edycja i usuwanie fiszek (JSON/HTML)
    │   ├── ProfileController.php # App\Controller\ProfileController: GET /api/me/stats i widok profilu
    │   ├── ProjectController.php # App\Controller\ProjectController: index, show(int $id)
    │   ├── SettingsController.php # App\Controller\SettingsController: GET/PATCH /api/settings (preferencje JSON)
    │   └── UserController.php    # App\Controller\UserController: edycja profilu, avatar i zmiana hasła
    ├── repositories/
    │   ├── BaseRepository.php    # klasa bazowa repozytoriów PDO z transakcjami
    │   ├── DeckRepositoryInterface.php
    │   ├── FlashcardRepositoryInterface.php
    │   ├── PgDeckRepository.php  # repozytorium zestawów PostgreSQL (CRUD, statystyki, transakcyjne usuwanie)
    │   ├── PgFlashcardRepository.php # repozytorium fiszek PostgreSQL z postępem Leitnera
    │   ├── PgUserRepository.php  # repozytorium użytkowników PostgreSQL
    │   ├── PgUserSettingsRepository.php # repozytorium ustawień użytkownika (ON CONFLICT DO UPDATE)
    │   ├── PgUserStatsRepository.php # repozytorium widoku v_user_stats
    │   ├── RepositoryInterface.php
    │   ├── UserRepositoryInterface.php
    │   ├── UserSettingsRepositoryInterface.php
    │   └── UserStatsRepositoryInterface.php
    ├── services/
    │   ├── AuthService.php       # App\Service\AuthService: rejestracja i uwierzytelnianie
    │   ├── DeckService.php       # App\Service\DeckService: CRUD zestawów, autoryzacja DeckPolicy, widoczność
    │   ├── FlashcardService.php  # App\Service\FlashcardService: dodawanie, edycja i usuwanie fiszek z walidacją limitów
    │   ├── ImageUploadService.php # App\Service\ImageUploadService: bezpieczny upload i skalowanie GD 256px avatarów
    │   ├── LevelService.php      # App\Service\LevelService: krzywa poziomów EXP, rangi i obramówki poziomów
    │   ├── LoginRateLimiter.php  # App\Service\LoginRateLimiter: ochrona przed brute-force
    │   ├── ServiceInterface.php  # interfejs bazowy serwisów
    │   ├── UserService.php       # App\Service\UserService: edycja profilu (unikalność e-maila) i zmiana hasła
    │   ├── UserSettingsService.php # App\Service\UserSettingsService: walidacja i zapis preferencji użytkownika
    │   ├── UserStatsService.php  # App\Service\UserStatsService: agregacja statystyk v_user_stats, serii i EXP
    │   └── Policies/
    │       └── DeckPolicy.php    # App\Service\Policies\DeckPolicy: autoryzacja zasobów talii
    └── core/
        ├── Bootstrap.php         # App\Core\Bootstrap: inicjalizacja kontenera, rejestracja tras, dispatch
        ├── Config.php            # App\Core\Config: final readonly Config, typowane gettery z getenv()
        ├── Container.php         # App\Core\Container: kontener DI, bind, singleton, autowiring przez refleksję
        ├── Database.php          # App\Core\Database: połączenie PDO z env, obsługa transakcji (transactional)
        ├── ErrorHandler.php      # App\Core\ErrorHandler: centralna obsługa wyjątków, mapowanie kodów HTTP 400-500, HTML/JSON
        ├── Router.php            # App\Core\Router: rejestracja tras (GET/POST/PUT/PATCH/DELETE), regex params, middleware pipeline, 404/405
        ├── Session.php           # App\Core\Session: bezpieczna sesja (HttpOnly, SameSite, regeneration, timeout, flash)
        ├── Translator.php        # App\Core\Translator: obsługa tłumaczeń i18n (PL/EN) z podmianą parametrów
        ├── Validator.php         # App\Core\Validator: backendowy walidator reguł (required, email, min, max, between, in, enum, same)
        ├── View.php              # App\Core\View: silnik szablonów *.html.php z obsługą layoutów i partiali
        ├── helpers.php           # globalny helper escapowania e() (htmlspecialchars ENT_QUOTES UTF-8)
        ├── Middleware/           # App\Core\Middleware: MiddlewareInterface
        │   ├── AuthMiddleware.php # Weryfikacja uwierzytelnienia (401 / redirect)
        │   ├── MiddlewareInterface.php
        │   └── RoleMiddleware.php # Weryfikacja ról RBAC (403 Forbidden)
        └── Http/                 # App\Core\Http: Request, Response, JsonResponse, RedirectResponse
            ├── JsonResponse.php
            ├── RedirectResponse.php
            ├── Request.php
            └── Response.php
```

Docelowe katalogi (tworzyć zgodnie z tym układem):
`src/models/`, `src/repositories/`, `src/services/`, `src/core/` (Database, Session, Auth, Translator, Request/Response), `src/exceptions/`,
`public/views/partials/` (header, nav, footer), `public/css/`, `public/js/`, `public/uploads/` (poza gitem),
`lang/pl.php`, `lang/en.php`, `database/schema.sql` (eksport), `cron/`, `tests/` (PHPUnit).

## 4. Routing

| Metoda | Ścieżka          | Kontroler::akcja              | Typ trasy           | Uwagi |
|--------|------------------|-------------------------------|---------------------|-------|
| GET    | `/`              | DefaultController::index      | statyczna           |       |
| GET    | `/projects`      | ProjectController::index      | statyczna           | TODO query param (np. `?q=`) |
| GET    | `/projects/{id}` | ProjectController::show       | path param (`\d+`)  | TODO 404 gdy brak rekordu |
| GET    | `/register`      | AuthController::showRegister  | statyczna           | formularz rejestracji |
| POST   | `/register`      | AuthController::register      | statyczna           | walidacja i rejestracja (HTML/JSON) |
| GET    | `/login`         | AuthController::showLogin     | statyczna           | formularz logowania |
| POST   | `/login`         | AuthController::login         | statyczna           | weryfikacja hasła, rate limiting, sesja |
| POST   | `/logout`        | AuthController::logout        | statyczna           | unieważnienie sesji i ciasteczka |
| GET    | `/logout`        | AuthController::logout        | statyczna           | wylogowanie z przekierowaniem do /login |
| GET    | `/profile/edit`  | UserController::showEditProfile | statyczna         | ekran Bezpieczeństwo i konto (AuthMiddleware) |
| POST   | `/profile/edit`  | UserController::updateProfile | statyczna           | edycja własnego profilu HTML/JSON (AuthMiddleware, CSRF) |
| POST   | `/profile/password` | UserController::changePassword | statyczna       | zmiana hasła z weryfikacją obecnego (AuthMiddleware, CSRF) |
| POST   | `/profile/avatar` | UserController::uploadAvatar | statyczna           | upload zdjęcia profilowego z walidacją finfo/GD (AuthMiddleware, CSRF) |
| POST   | `/api/profile/avatar` | UserController::uploadAvatar | statyczna       | asynchroniczny upload zdjęcia profilowego Fetch JSON |
| GET    | `/api/settings`  | SettingsController::show      | statyczna           | pobranie preferencji zalogowanego użytkownika (JSON) |
| PATCH  | `/api/settings`  | SettingsController::update    | statyczna           | zapis celu dziennego (1-500), motywu, powiadomień i strefy (Fetch JSON, CSRF) |
| GET    | `/profile`       | ProfileController::index      | statyczna           | widok Profil i Ustawienia mobile wg Figma (AuthMiddleware) |
| GET    | `/api/me/stats`  | ProfileController::meStats    | statyczna           | statystyki użytkownika z `v_user_stats`, serie i poziom EXP (JSON) |
| GET    | `/decks`         | DeckController::index         | statyczna           | lista zestawów użytkownika z filtrowaniem i wyszukiwaniem `?q=` |
| POST   | `/decks`         | DeckController::store         | statyczna           | utworzenie nowego zestawu (PRIVATE/PUBLIC, CSRF) |
| GET    | `/decks/{id:\d+}`| DeckController::show          | path param (`\d+`)  | szczegóły zestawu (404 dla prywatnego cudzego zestawu) |
| POST   | `/decks/{id:\d+}/edit` | DeckController::update   | path param (`\d+`)  | edycja zestawu tylko przez właściciela lub ADMIN (403) |
| POST   | `/decks/{id:\d+}/delete` | DeckController::delete | path param (`\d+`)  | transakcyjne usunięcie zestawu z kaskadą (403 dla nie-właściciela) |
| POST   | `/api/decks/{id:\d+}/flashcards` | FlashcardController::store | path param (`\d+`) | API JSON dodawania fiszki bez przeładowania (201, właściciel) |
| PATCH  | `/api/decks/{deckId:\d+}/flashcards/{cardId:\d+}` | FlashcardController::update | path param (`\d+`) | API JSON edycji fiszki (właściciel) |
| DELETE | `/api/decks/{deckId:\d+}/flashcards/{cardId:\d+}` | FlashcardController::delete | path param (`\d+`) | API JSON usunięcia fiszki (właściciel) |
| POST   | `/decks/{id:\d+}/flashcards` | FlashcardController::store | path param (`\d+`) | formularzowe dodanie fiszki w zestawie |
| POST   | `/decks/{deckId:\d+}/flashcards/{cardId:\d+}/edit` | FlashcardController::update | path param (`\d+`) | formularzowa edycja fiszki w zestawie |
| POST   | `/decks/{deckId:\d+}/flashcards/{cardId:\d+}/delete` | FlashcardController::delete | path param (`\d+`) | formularzowe usunięcie fiszki w zestawie |
| GET    | `/discover`      | DiscoverController::index     | statyczna           | wyszukiwanie ILIKE (`?q=`), sortowanie i paginacja (`?page=`) zestawów PUBLIC |
| GET    | `/api/decks/public` | DiscoverController::publicDecksJson | statyczna    | API JSON wyszukiwania publicznych zestawów na żywo (Fetch + debounce) |
| POST   | `/decks/{id:\d+}/study/start` | DiscoverController::startStudy | path param (`\d+`) | inicjalizacja własnego postępu Leitnera użytkownika dla zestawu |
| POST   | `/api/decks/{id:\d+}/study/start` | DiscoverController::startStudy | path param (`\d+`) | API JSON inicjalizacji postępu nauki zestawu |
| *      | brak dopasowania | DefaultController::notFound   | fallback            | HTTP 404 |

## 5. Uruchomienie

```bash
cp .env.example .env
docker compose up --build
```

| Usługa        | Port hosta (domyślny)   | Nazwa w sieci |
|---------------|-------------------------|---------------|
| server (nginx)| `${APP_PORT:-8080}`     | server        |
| php-fpm       | —                       | php:9000      |
| PostgreSQL    | `${POSTGRES_PORT:-5433}`| db:5432       |
| Mailpit       | `${MAILPIT_PORT:-8025}` | mailpit (SMTP 1025) |
| pgAdmin       | `${PGADMIN_PORT:-5050}` | pgadmin-wdpai |

## 6. Zmienne środowiskowe

| Zmienna | Opis |
|---------|------|
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, `APP_PORT` | konfiguracja środowiska aplikacji, URL, strefa czasowa i port HTTP |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | połączenie PDO z bazą danych PostgreSQL w PHP |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`, `POSTGRES_PORT` | kontener bazy danych PostgreSQL |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` | konfiguracja wysyłki e-mail (SMTP / Mailpit) |
| `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD`, `PGADMIN_PORT`, `PGADMIN_CONTAINER_NAME` | pgAdmin |
| `MAILPIT_PORT` | UI Mailpit |

## 7. Baza danych

- Schemat / eksport: docelowo w `database/schema.sql` (ładowany automatycznie przez `docker-entrypoint-initdb.d`).
- Model danych (3NF):
  * `users` — użytkownicy, hasła (hash), rola (`USER`/`ADMIN`), saldo `coins`, `gems`, ścieżka avatara `avatar_path`.
  * `user_settings` — preferencje (cel dzienny, powiadomienia, motyw, strefa).
  * `decks` — talie fiszek (tytuł, opis, flaga publiczna, autor).
  * `flashcards` — pojedyncze fiszki (przód, tył, podpowiedź).
  * `user_flashcard_progress` — postęp Leitnera per użytkownik per fiszka: `box` (1-5), `next_review_at`, `consecutive_correct`.
  * `study_sessions` & `review_logs` — sesje i historia pojedynczych powtórek.
  * `currency_transactions` — audytowalna księga transakcji monet i klejnotów.
  * `daily_activity` & `daily_tests` — serie dni (streaks) i codzienne testy wiedzy.
  * `shop_items` & `user_items` — sklep z nagrodami (awatary, odznaki, motywy) i ekwipunek.
  * `password_resets` — tokeny bezpiecznego resetowania hasła.
- Integralność: `CHECK (box BETWEEN 1 AND 5)`, `CHECK (coins >= 0 AND gems >= 0)`, `CHECK (daily_goal > 0)`.
- Relacje i indeksy: `UNIQUE(user_id, flashcard_id)`, `UNIQUE(user_id, item_id)`, `UNIQUE(user_id, activity_date)`, `UNIQUE(email)`. Indeksy na `next_review_at`, `decks.is_public`, `user_id`.

## 8. Konwencje

- Nazwy klas `PascalCase`, metody/zmienne `camelCase`, tabele SQL `snake_case` w liczbie mnogiej.
- Jedna klasa = jeden plik, nazwa pliku = nazwa klasy.
- Teksty UI wyłącznie przez mechanizm tłumaczeń (PL/EN), nie na sztywno w widokach/kontrolerach.
- CSS w plikach `.css` (bez stylów inline); motyw przez `data-theme` na `<html>` + `localStorage` + skrypt anty-FOUC w `<head>`.
- JS w modułach (`public/js/*.js`), Fetch API z obsługą statusów, ładowania i błędów.
- Formularze POST z tokenem CSRF; hasła `password_hash`/`password_verify`; `session_regenerate_id(true)` po logowaniu.
- Commity: małe, logiczne, jedna zmiana = jeden commit — format opisany w sekcji „Konwencja commitów” poniżej.
- Bez `var_dump`, `die`, martwego kodu w commitach.

### Konwencja commitów

Format komunikatu:

```text
[KAN-xx] prefiks: krótki opis w trybie rozkazującym (po angielsku)
```

Przykłady: `[KAN-22] docs: define branching strategy and commit convention`, `[KAN-38] feat: implement login endpoint and credential verification`.

| Prefiks    | Zastosowanie      | Przykład                                                |
|------------|-------------------|---------------------------------------------------------|
| `feat`     | Nowa funkcja      | `[KAN-37] feat: add registration service and repository`|
| `fix`      | Naprawa błędu     | `[KAN-19] fix: update dockerfile casing`                |
| `docs`     | Dokumentacja      | `[KAN-22] docs: define branching strategy and commit convention` |
| `refactor` | Zmiana struktury  | `[KAN-28] refactor: extract view renderer and helper e` |
| `test`     | Testy             | `[KAN-37] test: cover auth service registration`        |
| `chore`    | Konfiguracja      | `[KAN-21] chore: configure composer dependencies`       |

Zasady: opis małą literą, bez kropki na końcu, maks. ~72 znaki; aktualizacja AGENTS.md wchodzi w ten sam commit co zmiana, której dotyczy.

## 9. Znane problemy (do naprawy)

- ~~`docker-compose.yaml` odwołuje się do `docker/nginx/Dockerfile` i `docker/php/Dockerfile`, a pliki nazywają się `dockerfile` (małą literą) — na Linuksie/czystym środowisku build się nie powiedzie.~~ _(naprawione)_
- ~~Wolumen `pg-data` jest zadeklarowany, ale nieużywany przez `db` (dane nie są utrwalane) — dodać `pg-data:/var/lib/postgresql/data`.~~ _(naprawione)_
- ~~`links:` jest przestarzałe — zastąpić `depends_on`.~~ _(naprawione)_
- ~~Brak `.env.example`.~~ _(naprawione)_
- Komentarze w `Routing.php` i `index.php` mają uszkodzone kodowanie (zapisać jako UTF-8).
- ~~Ładowanie klas przez `require_once` — rozważyć autoloader Composer (PSR-4).~~ _(naprawione)_

## 10. Checklista kryteriów oceny

Status: ⬜ brak · 🟨 częściowo · ✅ zrobione

| Nr | Kryterium | Status | Gdzie / uwagi |
|----|-----------|--------|---------------|
| 1 | README.md (opis, uruchomienie, demo, zrzuty, przepływ, architektura, ERD, testy, link) | 🟨 | README.md zawiera opis, konta demo, architekturę warstw, diagram ERD 3NF |
| 2 | Docker (`docker compose up --build`, nazwy usług, wolumen, opis portów/zmiennych) | 🟨 | `docker-compose.yaml` naprawiony; brak opisu w `README.md` |
| 3 | Architektura (warstwy, diagram w README) | ✅ | src/Core, Controller, Service, Repository, Model, Exception; diagram Mermaid w README.md |
| 4 | Routing (metody, statyczna, regex, path param + walidacja, query param, 400/404) | ✅ | Router w src/core/Router.php: GET/POST/PUT/PATCH/DELETE, override _method, regex {id:\d+}, 404/405, middleware, testy tests/Unit/RouterTest.php |
| 5 | **Obiektowy backend** (warunek konieczny) | ✅ | PSR-4 autoloader Composer, strict_types, podział na warstwy Controller/Service/Repository/Model/Core |
| 6 | ERD Mermaid w README | ✅ | Diagram ERD Mermaid w README.md (relacje 3NF, klucze, atrybuty) |
| 7 | Git (małe commity, merge do main) | ✅ | workflow gałęzi i konwencja commitów w README.md i AGENTS.md |
| 8 | Realizacja tematu (pełny proces, demo) | ⬜ | |
| 9 | HTML semantyczny, wspólne partiale, formularze z etykietami | ✅ | widoki logowania i rejestracji (views/auth/*) z semantycznym HTML, etykietami, autocomplete, layout i partiale |
| 10 | PostgreSQL (konfiguracja poza kodem, parametryzacja, mapowanie) | 🟨 | App\Core\Database (PDO pgsql z env), App\Repository\BaseRepository (prepared statements, transactions) |
| 11 | Złożoność bazy (relacje, ograniczenia, normalizacja) | ✅ | 13 tabel w 3NF, CHECK (box 1-5, saldo>=0, cele>0, cena>=0), UNIQUE, indeksy |
| 12 | Eksport `.sql` | ✅ | database/schema.sql oraz docker/db/01_schema.sql (docker-entrypoint-initdb.d) |
| 13 | PHP (nowoczesny, typy, obsługa błędów) | 🟨 | PHP 8.3, `strict_types`, Composer PSR-4 autoloader |
| 14 | JavaScript (walidacja, zdarzenia, DOM, moduły) | ✅ | public/js (auth-login.js, auth-register.js, main.js) w ES6, walidacja zdarzeń, obsługa ARIA aria-invalid |
| 15 | Fetch API (GET + POST, JSON, statusy, loading) | ✅ | Fetch GET (`/api/me/stats`, `/api/decks/public`) + POST/PATCH (`/api/decks/{id}/flashcards`, `/api/settings`, `/api/profile/avatar`) z obsługą loading i statusów HTTP |
| 16 | Design (spójny, CSS w plikach) | ✅ | `public/css/main.css` z systemem tokenów Figma MemoSwipe, kartami Bento, bez stylów inline |
| 17 | Responsywność (≥5 widoków) | ✅ | 7 responsywnych widoków mobile/tablet/desktop (`login`, `register`, `profile/index`, `profile/edit`, `decks/index`, `decks/show`, `decks/discover`) |
| 18 | Dark/light mode (`data-theme`, localStorage, prefers-color-scheme, anty-FOUC) | ✅ | zmienne CSS `data-theme` w `main.css`, anty-FOUC w `layout.html.php`, przełącznik Jasny/Ciemny/System w `main.js` i `settings.js` + zapis w DB |
| 19 | WCAG + raport (Lighthouse/axe/WAVE) w README | ⬜ | |
| 20 | Logowanie (hash, bezpieczny komunikat, redirect) | ✅ | password_verify, password_needs_rehash, bezpieczny komunikat błędu, rate limiting |
| 21 | Sesja (regeneracja ID, flagi cookie) | ✅ | App\Core\Session (HttpOnly, SameSite=Lax, Secure w prod, idle timeout, flash messages) |
| 22 | Uprawnienia (backend, 401/403) | ✅ | AuthMiddleware (401 / redirect), RoleMiddleware (403), DeckPolicy (autoryzacja zasobów) |
| 23 | Role (≥2, np. USER/ADMIN) | ✅ | Enum Role::USER i Role::ADMIN, RoleMiddleware, polityki autoryzacji zasobów |
| 24 | Wylogowanie (unieważnienie sesji i cookie) | ✅ | AuthController::logout, unieważnienie sesji i ciasteczka, CSRF |
| 25 | Widok / trigger / funkcja / transakcja | ✅ | Widok SQL v_user_stats, triggery updated_at oraz flashcard_count, funkcja leitner_interval |
| 26 | JOIN + przemyślane ON DELETE/ON UPDATE | ✅ | ON DELETE CASCADE dla relacji decks/cards/progress/settings, RESTRICT dla user_items, SET NULL dla logs |
| 27 | Security Bingo + tabela w README | ⬜ | |
| 28 | Brak replikacji kodu | 🟨 | |
| 29 | Czystość kodu | 🟨 | |
| 30 | Tłumaczenia PL/EN (także walidacja/błędy) | 🟨 | App\Core\Translator (PL/EN w lang/pl.php i lang/en.php), komunikaty walidacji w Validator |
| 31 | Testy jednostkowe (+ polecenie uruchomienia) | ✅ | zestaw testów PHPUnit (`tests/Unit/*`, ~90 testów) uruchamiany w kontenerze PHP |
| 32 | CRON (harmonogram, log, idempotencja) | ⬜ | |
| 33 | PHPMailer / SMTP (Mailpit lokalnie) | ⬜ | usługa mailpit istnieje; zależność `phpmailer/phpmailer` w `composer.json` |
| 34 | Upload zdjęcia (rozmiar, MIME, rozszerzenie, unikalna nazwa, ścieżka w DB) | ✅ | `ImageUploadService` (limit 2MB, `finfo`, `getimagesize`, `random_bytes`, GD 256x256, `users.avatar_path`, blokada PHP w nginx `/uploads`) |
| 35 | `.env` + `.env.example` | ✅ | `.env` w `.gitignore`, utworzono `.env.example` i `src/core/Config.php` |
| 36 | Deploy (publiczny URL w README) | ⬜ | |

## 11. Rejestr zaimplementowanych funkcjonalności

> Dopisuj nowe wiersze na dole. Jeden wiersz = jedna funkcjonalność / zmiana.

| Data | Funkcjonalność | Pliki | Kryteria |
|------|----------------|-------|----------|
| 2026-11-11 | Szkielet Docker (nginx, php-fpm 8.3, postgres 16, mailpit, pgAdmin) | `docker-compose.yaml`, `docker/**` | 2 |
| 2026-11-11 | Router obiektowy (GET/POST, parametry `{id}`) + fallback 404 | `Routing.php`, `public/index.php` | 4, 5 |
| 2026-11-11 | Kontrolery bazowe i widoki (home, projects, project, not-found) | `src/controllers/*`, `public/views/*` | 3, 5 |
| 2026-11-11 | Utworzenie AGENTS.md | `AGENTS.md` | 29 |
| 12-11-2026 | Naprawa `docker-compose.yaml` (wielkość liter `Dockerfile`, `depends_on` z `pg_isready`, wolumen `pg-data`) | `docker-compose.yaml`, `docker/nginx/Dockerfile`, `docker/php/Dockerfile` | 2 |
| 12-11-2026 | Dodanie SKILLS.md oraz workspace skills dla agentów (.agents/skills) | `SKILLS.md`, `.agents/skills/**` | 3, 5, 10, 20, 27, 29 |
| 12-11-2026 | Utworzenie `.env.example` oraz klasy `Config` (`src/core/Config.php`) i przekazanie `env_file: .env` do `php` | `.env.example`, `src/core/Config.php`, `docker-compose.yaml` | 5, 10, 35 |
| 12-11-2026 | Uproszczenie konwencji commitów (usunięcie prefiksów zadań) i weryfikacja braku zewnętrznych zależności LLM | `AGENTS.md`, `SKILLS.md` | 29 |
| 12-11-2026 | Dodanie Composer z autoloaderem PSR-4 (`App\` -> `src/`), zależnościami (`phpmailer/phpmailer`, `phpunit/phpunit`), przestrzeniami nazw i zastąpienie `require_once` klas autoloaderem | `composer.json`, `docker/php/Dockerfile`, `public/index.php`, `Routing.php`, `src/controllers/*`, `src/core/Config.php` | 5, 13, 31, 33 |
| 21-11-2026 | Ustalenie strategii gałęzi Git i konwencji commitów ([KAN-xx] prefiks: opis) oraz opis workflow w README (KAN-22) | `README.md`, `AGENTS.md`, `SKILLS.md` | 7 |
| 21-11-2026 | Zaprojektowanie struktury katalogów i warstw backendu OOP (src/Core, Controller, Service, Repository, Model, Exception, public/views/partials) i diagramu warstw w README (KAN-23) | `src/**`, `public/views/partials/**`, `README.md`, `AGENTS.md` | 3, 5 |
| 21-11-2026 | Implementacja obiektów Request i Response (HTML/JSON/redirect), refaktoryzacja kontrolerów i testy jednostkowe Http (KAN-24) | `src/core/Http/**`, `src/controllers/**`, `Routing.php`, `tests/Unit/HttpTest.php`, `AGENTS.md` | 5, 13 |
| 21-11-2026 | Przebudowa Routera (App\Core\Router): metody GET/POST/PUT/PATCH/DELETE, override _method, parametry regex {id:\d+}, query params, obsługa 404/405, pipeline middleware i testy jednostkowe (KAN-25) | `src/core/Router.php`, `src/core/Middleware/**`, `Routing.php`, `public/index.php`, `tests/Unit/RouterTest.php`, `AGENTS.md` | 4 |
| 21-11-2026 | Implementacja kontenera DI (App\Core\Container) z autowiringiem refleksyjnym, klasy Bootstrap i integracja z Routerem (KAN-26) | `src/core/Container.php`, `src/core/Bootstrap.php`, `src/core/Router.php`, `public/index.php`, `tests/Unit/ContainerTest.php`, `AGENTS.md` | 3, 5 |
| 21-11-2026 | Centralna obsługa wyjątków (App\Core\ErrorHandler), klasy wyjątków HTTP (400, 401, 403, 404, 409, 422), widoki błędów i testy (KAN-27) | `src/core/ErrorHandler.php`, `src/exceptions/**`, `public/views/errors/**`, `tests/Unit/ErrorHandlerTest.php`, `AGENTS.md` | 4, 13 |
| 21-11-2026 | Refaktoryzacja AppController, wydzielenie silnika View (layout, partiale), helper e() i currentUser() (KAN-28) | `src/core/View.php`, `src/core/helpers.php`, `src/controllers/AppController.php`, `public/views/layout.html.php`, `public/views/*.html.php`, `tests/Unit/ViewTest.php`, `AGENTS.md` | 5, 9, 28 |
| 21-11-2026 | Implementacja klasy Database (PDO) z transakcjami oraz BaseRepository z helperami fetchOne/fetchAll/execute i testami (KAN-29) | `src/core/Database.php`, `src/repositories/BaseRepository.php`, `src/core/Bootstrap.php`, `tests/Unit/DatabaseTest.php`, `AGENTS.md` | 10, 28 |
| 21-11-2026 | Implementacja backendowego walidatora Validator oraz mechanizmu tłumaczeń i18n Translator (PL/EN) z testami (KAN-30) | `src/core/Validator.php`, `src/core/Translator.php`, `lang/pl.php`, `lang/en.php`, `src/core/Bootstrap.php`, `tests/Unit/ValidatorTest.php`, `AGENTS.md` | 13, 28, 30 |
| 21-11-2026 | Projekt schematu bazy danych w 3NF, opis ograniczeń integralności i dodanie diagramu ERD Mermaid w README (KAN-31) | `README.md`, `AGENTS.md` | 6, 11 |
| 21-11-2026 | Utworzenie fizycznego schematu bazy database/schema.sql i docker/db/01_schema.sql z ograniczeniami CHECK, FK ON DELETE, UNIQUE i indeksami (KAN-32) | `database/schema.sql`, `docker/db/01_schema.sql`, `AGENTS.md` | 11, 12, 26 |
| 22-11-2026 | Utworzenie widoku SQL v_user_stats do agregacji statystyk profilu oraz PgUserStatsRepository z testami (KAN-33) | `database/schema.sql`, `docker/db/01_schema.sql`, `src/repositories/UserStatsRepositoryInterface.php`, `src/repositories/PgUserStatsRepository.php`, `tests/Unit/UserStatsRepositoryTest.php`, `AGENTS.md` | 25, 26 |
| 22-11-2026 | Dodanie triggerów updated_at, licznika fiszek w talii oraz funkcji leitner_interval w PostgreSQL (KAN-34) | `database/schema.sql`, `docker/db/01_schema.sql`, `README.md`, `AGENTS.md` | 25 |
| 22-11-2026 | Utworzenie klas modeli domenowych i enumów (User, Deck, Flashcard, Progress, Shop, Role, LeitnerBox) z testami (KAN-35) | `src/models/**`, `tests/Unit/ModelTest.php`, `AGENTS.md` | 5, 23 |
| 22-11-2026 | Przygotowanie danych demonstracyjnych seed.sql i pełnego eksportu bazy database/dump.sql oraz opis kont demo (KAN-36) | `database/seed.sql`, `docker/db/02_seed.sql`, `database/dump.sql`, `README.md`, `AGENTS.md` | 1, 12 |
| 22-11-2026 | Implementacja PgUserRepository oraz serwisu AuthService (rejestracja z hashowaniem hasła, domyślna rola USER, settings i testy) (KAN-37) | `src/repositories/UserRepositoryInterface.php`, `src/repositories/PgUserRepository.php`, `src/services/AuthService.php`, `src/controllers/AuthController.php`, `tests/Unit/AuthServiceTest.php`, `AGENTS.md` | 20, 23 |
| 22-11-2026 | Implementacja backendu logowania (password_verify, ochrona przed brute-force LoginRateLimiter, bezpieczny komunikat, redirect i testy) (KAN-38) | `src/services/LoginRateLimiter.php`, `src/services/AuthService.php`, `src/controllers/AuthController.php`, `src/core/Bootstrap.php`, `tests/Unit/LoginTest.php`, `AGENTS.md` | 20 |
| 22-11-2026 | Bezpieczny menedżer sesji App\Core\Session (flagi cookies, regeneracja ID, timeout bezczynności, flash messages) i testy (KAN-39) | `src/core/Session.php`, `src/core/Bootstrap.php`, `src/controllers/AppController.php`, `src/controllers/AuthController.php`, `tests/Unit/SessionTest.php`, `AGENTS.md` | 21 |
| 22-11-2026 | Implementacja bezpiecznego wylogowania AuthController::logout (unieważnienie sesji i cookie), CSRF i testy (KAN-40) | `src/controllers/AuthController.php`, `src/core/CsrfToken.php`, `public/views/partials/nav.html.php`, `tests/Unit/LogoutTest.php`, `AGENTS.md` | 24 |
| 22-11-2026 | Middleware autoryzacji AuthMiddleware i RoleMiddleware (401/403), polityka uprawnień DeckPolicy i testy (KAN-41) | `src/core/Middleware/AuthMiddleware.php`, `src/core/Middleware/RoleMiddleware.php`, `src/services/Policies/DeckPolicy.php`, `tests/Unit/AuthorizationTest.php`, `AGENTS.md` | 22, 23 |
| 22-11-2026 | Responsywny widok logowania mobile (views/auth/login.html.php), arkusz main.css (motywy, formularze, karty) i walidacja JS (KAN-42) | `public/css/main.css`, `public/views/auth/login.html.php`, `public/js/auth-login.js`, `public/js/main.js`, `AGENTS.md` | 9, 14, 16, 18, 20 |
| 22-11-2026 | Responsywny widok rejestracji mobile (views/auth/register.html.php) spójny z Figma, walidacja JS w ES6 oraz redirect do logowania z komunikatem (KAN-43) | `public/views/auth/register.html.php`, `public/js/auth-register.js`, `public/views/auth/login.html.php`, `AGENTS.md` | 9, 14, 16, 20 |
| 30-11-2026 | Zapisanie `composer.lock` oraz poprawka domyślnego adresu `PGADMIN_DEFAULT_EMAIL` w `docker-compose.yaml` | `composer.lock`, `docker-compose.yaml`, `AGENTS.md` | 2, 13 |
| 30-11-2026 | Edycja profilu użytkownika (nazwa, unikalny e-mail) i bezpieczna zmiana hasła z weryfikacją obecnego hasła oraz ekran „Bezpieczeństwo i konto” (KAN-44) | `src/services/UserService.php`, `src/controllers/UserController.php`, `src/repositories/UserRepositoryInterface.php`, `src/repositories/PgUserRepository.php`, `public/views/profile/edit.html.php`, `public/js/profile-edit.js`, `public/css/main.css`, `lang/pl.php`, `lang/en.php`, `tests/Unit/UserServiceTest.php`, `AGENTS.md` | 9, 14, 15, 22, 30 |
| 30-11-2026 | Bezpieczny upload zdjęcia profilowego z walidacją rozmiaru (2MB), MIME (finfo), getimagesize, unikalną nazwą random_bytes, skalowaniem GD 256px, zapisem w users.avatar_path i blokadą PHP w /uploads (KAN-45) | `src/services/ImageUploadService.php`, `src/services/UserService.php`, `src/controllers/UserController.php`, `src/models/User.php`, `database/schema.sql`, `docker/db/01_schema.sql`, `database/dump.sql`, `docker/nginx/nginx.conf`, `.gitignore`, `README.md`, `tests/Unit/ImageUploadServiceTest.php`, `AGENTS.md` | 12, 27, 31, 34 |
| 30-11-2026 | Ustawienia preferencji użytkownika: cel dzienny (1–500), powiadomienia o powtórkach, wybór motywu Jasny/Ciemny/System (localStorage + DB) i strefa czasowa przez PATCH /api/settings (KAN-46) | `src/models/UserSettings.php`, `src/repositories/UserSettingsRepositoryInterface.php`, `src/repositories/PgUserSettingsRepository.php`, `src/services/UserSettingsService.php`, `src/controllers/SettingsController.php`, `public/js/settings.js`, `public/js/main.js`, `public/views/layout.html.php`, `database/schema.sql`, `docker/db/01_schema.sql`, `database/seed.sql`, `database/dump.sql`, `README.md`, `tests/Unit/UserSettingsServiceTest.php`, `AGENTS.md` | 15, 18, 30, 31 |
| 30-11-2026 | Serwis statystyk użytkownika UserStatsService (v_user_stats, aktualna i rekordowa seria, talie), krzywa poziomów EXP LevelService oraz endpoint GET /api/me/stats (KAN-47) | `src/services/UserStatsService.php`, `src/services/LevelService.php`, `src/repositories/UserStatsRepositoryInterface.php`, `src/repositories/PgUserStatsRepository.php`, `src/controllers/ProfileController.php`, `src/core/Bootstrap.php`, `tests/Unit/UserStatsServiceTest.php`, `AGENTS.md` | 15, 25, 31 |
| 30-11-2026 | Responsywny widok Profil i Ustawienia (mobile) zgodny z Figma (karta profilu z avatarem, obramówka poziomu, pasek XP, kafelki statystyk, cel dzienny, wygląd, ustawienia Fetch, wylogowanie oraz wspólny header/bottom nav) (KAN-48) | `public/views/profile/index.html.php`, `public/views/partials/header.html.php`, `public/views/partials/nav.html.php`, `public/js/profile.js`, `public/css/main.css`, `public/images/figma/profile/*`, `src/controllers/ProfileController.php`, `lang/pl.php`, `lang/en.php`, `tests/Unit/UserStatsServiceTest.php`, `AGENTS.md` | 9, 15, 16, 17, 18 |
| 01-12-2026 | Implementacja DeckRepository, FlashcardRepository, DeckService i DeckController (CRUD zestawów PRIVATE/PUBLIC, autoryzacja 403 właściciel/ADMIN, transakcyjne usuwanie z ON DELETE CASCADE i testy) (KAN-49) | `src/repositories/DeckRepositoryInterface.php`, `src/repositories/PgDeckRepository.php`, `src/repositories/FlashcardRepositoryInterface.php`, `src/repositories/PgFlashcardRepository.php`, `src/services/DeckService.php`, `src/controllers/DeckController.php`, `public/views/decks/*`, `tests/Unit/DeckServiceTest.php`, `AGENTS.md` | 4, 10, 22, 25, 26, 31 |
| 01-12-2026 | Implementacja FlashcardService i FlashcardController: dodawanie, edycja i usuwanie fiszek z walidacją długości, weryfikacją właściciela oraz API JSON POST /api/decks/{id}/flashcards (KAN-50) | `src/services/FlashcardService.php`, `src/controllers/FlashcardController.php`, `src/core/Bootstrap.php`, `lang/pl.php`, `lang/en.php`, `tests/Unit/FlashcardServiceTest.php`, `AGENTS.md` | 4, 15, 22, 31 |
| 01-12-2026 | Odkrywanie publicznych zestawów: parametryzowane wyszukiwanie ILIKE z JOIN do autora, paginacja GET /discover, live search Fetch GET /api/decks/public z debounce oraz inicjalizacja własnego postępu Leitnera użytkownika (KAN-51) | `src/controllers/DiscoverController.php`, `src/services/DeckService.php`, `src/repositories/PgDeckRepository.php`, `public/views/decks/discover.html.php`, `public/js/discover.js`, `tests/Unit/DiscoverDecksTest.php`, `AGENTS.md` | 4, 15, 26, 31 |
| 01-12-2026 | Responsywny widok Moje Zestawy (mobile) zgodny z Figma: karty z procentem opanowania i liczbą powtórek na dziś, filtry kategorii, stan pusty i panel nowego zestawu (KAN-52) | `public/views/decks/index.html.php`, `public/js/decks-index.js`, `public/css/main.css`, `public/images/figma/decks/*`, `src/controllers/DeckController.php`, `lang/pl.php`, `lang/en.php`, `tests/Unit/DeckServiceTest.php`, `AGENTS.md` | 9, 16, 17 |
| 01-12-2026 | Responsywny widok Szczegóły Zestawu (mobile) zgodny z Figma: wizualizacja 5 pudełek Leitnera, metryki zestawu, lista fiszek, start powtórek oraz warunkowe akcje edycji/usuwania wyłącznie dla właściciela (KAN-53) | `public/views/decks/show.html.php`, `public/js/deck-detail.js`, `public/css/main.css`, `public/images/figma/deck-detail/*`, `src/controllers/DeckController.php`, `lang/pl.php`, `lang/en.php`, `tests/Unit/DeckServiceTest.php`, `AGENTS.md` | 9, 15, 16, 17, 22 |
