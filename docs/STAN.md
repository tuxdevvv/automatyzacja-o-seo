# Stan projektu i notatka przekazania (19.12.2026)

Wszystko, co trzeba wiedzieć, żeby podjąć pracę w nowej sesji. Plan etapów: `PLAN.md`,
wyniki sprawdzeń hostingu: `WERYFIKACJE.md`, wgrywanie na Getspace: `WDROZENIE.md`.
Repo jest publiczne: tu nie ma i nie może być haseł, tokenów, loginu hostingu ani danych klientów.

## Jak pracujemy z właścicielem
- Rozmowa po polsku, właściciel nie jest programistą. Decyzje techniczne w całości po stronie Claude
  („ty decydujesz”); właściciel wykonuje kroki na serwerze i mówi, co mu się podoba lub czego brakuje.
- Właściciel pracuje głównie z telefonu: File Manager i DirectAdmin w przeglądarce, zrzuty ekranu.
  Instrukcje mają być krok po kroku, z dokładnymi ścieżkami folderów, bez SSH i bez konsoli.
- Budujemy małymi etapami, każdy kończy się wynikiem bramki (`make test` itd.), potem paczka do wgrania.
- Właściciel chce widzieć panel na żywo na swoim serwerze, nie makiety. Wizualizacje/makiety odrzucił.

## Co jest zrobione (gałąź `claude/pensive-curie-cfzg3z`)
| Etap | Stan | Na Getspace? |
|---|---|---|
| 1 Weryfikacje | Getspace sprawdzony, cyber_Folks odłożony | – |
| 2 Repo i narzędzia | zaliczony | – |
| 3 Fałszywy hosting | zaliczony | – |
| 4 Podpisane API i kolejka | zaliczony | tak (w kodzie) |
| 5 Ścieżka na żywo | czeka na worker w domu | nie |
| 6 Logowanie, 2FA, role, instalator | zaliczony | **tak, wgrany** |
| 7 Klienci, strony, dziennik | zaliczony (79 + 42 testy) | **nie, czeka na wgranie** |

Ostatnie wyniki bramek: `make test` panel 79 (MariaDB 10.6) + worker 42, `make test-integration` 4,
`make test-e2e` zaliczone (WordPress 7.2), `make audit` bez podatności, `make zip` zaliczony.

## Co jest teraz na serwerze (Getspace)
- Subdomena `panel.kopalniastron.pl`, folder `domains/panel.kopalniastron.pl/`:
  `panel/` = aplikacja (z `vendor/` i `.env`), `public_html/` = cienki `index.php`, CSS, fonty.
- Wgrana wersja: etap 6 + poprawka instalatora (opis błędu bazy). Baza MariaDB 10.6 założona
  w DirectAdmin; nazwy bazy i użytkownika mają przedrostek konta (login hostingu + `_`).
  Pierwszy błąd przy instalacji: w `.env` wpisane nazwy bez przedrostka.
- Migracje etapu 6 wykonane, pierwszy admin założony, właściciel się zalogował.
- **Otwarte na serwerze:**
  1. Linia `INSTALL_TOKEN` jest jeszcze w `panel/.env` (instalator dostępny). Zostawiona celowo,
     bo etap 7 ma nowe migracje: najpierw wgrać etap 7, uruchomić migracje, potem usunąć linię.
  2. 2FA admina prawdopodobnie jeszcze nieustawione (właściciel był na ekranie „Włącz kod z telefonu”;
     w wersji z etapu 6 jest tylko kod QR, którego nie da się zeskanować tym samym telefonem;
     etap 7 dodaje przycisk „Otwórz w aplikacji” i klucz do przepisania).
  3. `WORKER_SECRET` w `.env` pusty (celowo, do etapu 5).

### Następny krok na serwerze (wgranie etapu 7)
1. `make getspace` → `dist/panel-getspace.zip` (bez `.env`) i `dist/public_html-getspace.zip`.
2. Rozpakować pierwszą w `panel/` z nadpisaniem (`.env` zostaje), drugą w `public_html/`.
3. Otworzyć instalator (adres = `/instalacja/` + wartość `INSTALL_TOKEN` z `panel/.env`;
   właściciel ma go w rozmowie), „Uruchom migracje”.
4. Usunąć linię `INSTALL_TOKEN` z `.env`. Ustawić 2FA przyciskiem „Otwórz w aplikacji”,
   zapisać kody zapasowe.
5. Propozycja na start: dodać jako klienta samego właściciela i stronę `kopalniastron.pl`.

## Architektura w skrócie
- **Panel** (`web/`, Laravel 13, PHP 8.3) na Getspace. Nie skanuje stron i nie woła AI.
  Fortify (logowanie, TOTP), Argon2id, nagłówki bezpieczeństwa i CSP, zwykły CSS bez Node,
  fonty Manrope/Unbounded z własnego serwera, interfejs po polsku, strefa czasu Europe/Warsaw.
- **Worker** (`worker/`, Python 3.13) w domu: co 30–60 s pobiera zadanie z panelu
  (model „pull”, panel nigdy nie łączy się z domem), wykonuje je przez SSH na hostingu klienta
  (tylko klucz, sprawdzany odcisk serwera, komendy ze stałych wzorów), odsyła wynik.
  Rejestr hostingów (TOML) tylko w domu, nigdy w panelu ani w repo.
- **Kontrakty** (`contracts/`): `job.schema.json` (dziś jeden typ: `site.check`),
  `result.schema.json`, podpis HMAC (`signing.md` + `signing-vectors.json`).
- **Powiązanie strony z workerem:** pole `sites.alias` w panelu = `site_alias` w zadaniu
  = klucz w rejestrze hostingów workera.
- **Instalator** `/instalacja/<INSTALL_TOKEN>`: bo Getspace nie ma konsoli. Bez tokenu (min. 32 znaki)
  zwraca 404. Uruchamia migracje, zakłada pierwszego admina (tylko gdy żadnego nie ma).

## Najważniejsze decyzje
- Laravel zamiast Slim (Getspace: PHP 8.3.38, wszystkie rozszerzenia, Argon2id).
- Bez rejestracji, bez resetu hasła mailem, bez passkeys. Konta klientów zakłada admin.
- Admin bez potwierdzonego 2FA widzi tylko stronę ustawienia 2FA.
- Cudza strona klienta = 404 (nie 403), wpis `access.denied` w dzienniku.
- Dziennik tylko dopisuje; nigdy nie zapisuje haseł (przy nieudanym logowaniu tylko wpisany adres).
- `trustProxies` wyłączone (pozwalałoby podrobić IP i obejść limit prób).
- Paczka instalacyjna z `.env` (`make getspace-install`) tylko raz; nigdy do repo.

## Fakty o Getspace (bez danych logowania)
PHP 8.3.38 LiteSpeed, `exec`/`proc_open` wyłączone, 768 MB pamięci, 30 s na żądanie, `open_basedir`,
MariaDB 10.6.28 (`STRICT_TRANS_TABLES`, `localhost`), ok. 63,5 tys. użytych inode'ów
(limit wg regulaminu 100 lub 200 tys.; paczka panelu ma ok. 21,8 tys. plików, więc stare wersje
trzeba usuwać, nie dokładać). Edytor plików DirectAdmin ostrzega przy `.env`, ale zapisuje poprawnie.

## Kolejne etapy (propozycja kolejności)
1. Wgranie etapu 7 (wyżej).
2. Etap 5: worker w domu. Potrzebne od właściciela: jaki to serwer (Linux, Raspberry Pi, NAS),
   czy ma Dockera/Pythona 3.13. Potem: losowy `WORKER_SECRET` (min. 32 znaki) w `.env` panelu
   i w workerze, rejestr hostingów z kluczem SSH w domu, 24 h odpytywania bez blokady Getspace.
3. Etap 8: kopie bazy i alarm po 15 min ciszy workera.
4. Etap 9: ankieta i fakty klienta (z wersjami, lista „czego nie pisać”).

## Środowisko deweloperskie (sesje Claude Code w chmurze)
- `make test`, `make audit` itd. wymagają Dockera. W sesji chmurowej `dockerd` trzeba uruchomić ręcznie
  (po każdym restarcie sesji). Obrazy budują się przez proxy sesji: potrzebna nakładka compose
  z `network_mode: host`, `HTTPS_PROXY` i certyfikatem CA proxy (`/root/.ccr/ca-bundle.crt`)
  wkopiowanym do kontekstu budowania; port proxy zmienia się po restarcie.
  Nakładki trzymane poza repo (scratchpad), przekazywane przez `make test COMPOSE="docker compose -f
  infra/docker-compose.test.yml -f <nakładka>"` (zmienna środowiskowa nie wystarczy).
- Apt z Debiana jest blokowany przez proxy, dlatego obraz PHP to Ubuntu 24.04 (źródła po https).
- `make test-local` działa bez Dockera (SQLite), dobre do szybkich sprawdzeń.
- Tagów git nie da się wypchnąć z sesji (zdalny serwer zrywa połączenie); nie próbować.
- Lokalny `web/.env` (tylko deweloperski, w `.gitignore`) ma wygenerowany `APP_KEY`.
