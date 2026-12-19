# Automatyzacja SEO: plan w 20 małych etapach

**Zasada:** jeden etap = jedna sesja lub kilka, testy z wklejonym wynikiem, przegląd kodu, tag `etap-N`. Następny etap rusza dopiero po zaliczonej bramce. Do etapu 15 nic nie zapisuje na stronach klientów.

**Zmiana względem Twojego opisu:** masz już Panel Kopalni Stron (klienci, umowy, faktury). Nie buduję tego drugi raz: on zostaje źródłem umów i płatności, a nowy panel na Getspace dostaje tylko ankiety, propozycje, akceptacje i raporty.

## A. Sprawdzenie i szkielet
1. **Weryfikacje:** Getspace (PHP 8.3, rozszerzenia, limit plików, cron) i testowe konto cyber_Folks RUN (SSH, rsync, WP-CLI). Bramka: każdy punkt ma „tak/nie”, wybrane Laravel albo Slim.
2. **Repo i narzędzia:** `/web`, `/worker`, `/contracts`, `/infra`, blokady sekretów. Bramka: `make test` i `make zip` działają w kontenerach.
3. **Fałszywy hosting:** lokalny WordPress z SSH i strona statyczna. Bramka: test loguje się kluczem i czyta wersję WordPressa.
4. **Podpisane API i kolejka zadań.** Bramka: zły podpis, stary czas i powtórka są odrzucane; przerwane zadanie wraca do kolejki.
5. **Cała ścieżka na żywo, tylko odczyt:** panel → worker → SSH → panel. Bramka: 24 h odpytywania bez blokady Getspace.

## B. Bezpieczeństwo i klient
6. **Logowanie i role:** 2FA admina, limity prób, sesje. Bramka: testy logowania i CSRF.
7. **Izolacja klientów i dziennik zdarzeń.** Bramka: na każdej trasie klient A dostaje odmowę do danych klienta B.
8. **Kopie i alarmy.** Bramka: baza odtworzona z kopii, alarm po 15 min ciszy workera.
9. **Ankieta i fakty klienta**, z listą „czego nie pisać”. Bramka: każda zmiana tworzy nową wersję faktów.

## C. Skan i AI
10. **Skaner:** powolny, własny User-Agent. Bramka: wykrywa dokładnie błędy wstawione w stronę testową.
11. **Priorytety i „kluczowe problemy”.** Bramka: zero fałszywych krytycznych na Twoich stronach.
12. **Pisanie treści przez AI**, tylko z faktów. Bramka: brak danych daje `[[BRAK]]`, nie zgadywanie.
13. **Weryfikacja faktów**, osobny przebieg i reguły w kodzie. Bramka: wszystkie pułapki wyłapane.

## D. Zmiany na stronach
14. **Podgląd przed/po i akceptacja:** najpierw Ty, potem klient. Bramka: zmiana treści unieważnia zgodę.
15. **Kopia i cofanie**, najpierw na fałszywym hostingu. Bramka: celowo zepsuta zmiana cofa się sama.
16. **Publikacja na koncie testowym cyber_Folks.** Bramka: 10 udanych publikacji i 3 udane cofnięcia.

## E. Raporty i start
17. **Search Console.** Bramka: liczby zgodne z GSC.
18. **Raport miesięczny:** liczby wstawia kod, AI tylko komentuje. Bramka: zatwierdzasz raport dla własnej strony.
19. **Połączenie z Panelem Kopalni Stron** i dopracowanie wyglądu (360 px i 2560 px). Bramka: 7 dni zgodnych danych.
20. **Pilot z jednym klientem**, 4–6 tygodni. Bramka: brak incydentów albo cofnięcie poniżej 15 min.

## Decyzje (18.12.2026)
- Plan zatwierdzony przez właściciela. Repozytorium publiczne (decyzja właściciela): bez sekretów, danych klientów i adresów serwerów.
- Na razie budowa tylko lokalnie. Etapy 1, 5 i 16 (żywe hostingi) są odłożone, a ich bramki pozostają otwarte.
- Do prawnika: informacja o AI w umowie, RODO, regulamin panelu. Do księgowego: forma firmy. Termin: przed etapem 20.
- Pilot: klient do wyboru, po sprawdzeniu pakietu i za jego zgodą. Wcześniej nic nie łączy się z hostingiem klienta.

- 19.12.2026: decyzje techniczne (silniki, biblioteki, architektura) podejmuje Claude i zapisuje je tutaj z uzasadnieniem. Właściciel wykonuje kroki na serwerach i zgłasza, co mu się nie podoba lub czego brakuje.

## Stan
- Etap 1: część bez dostępu do hostingów gotowa (`WERYFIKACJE.md`), reszta odłożona.
- Etap 2: zaliczony 18.12.2026. Laravel 13.48 w `web/`, worker w `worker/`, kontrakt zadania `contracts/job.schema.json` (jeden typ: `site.check`) walidowany tymi samymi przykładami w PHP i Pythonie. `make test` w kontenerach (PHP 8.3 na Ubuntu 24.04, Python 3.13): 8 + 7 testów zielonych; `make audit` bez podatności; `make zip` buduje `dist/panel.zip` bez `.env`, testów i narzędzi deweloperskich, a podrzucony `.env` i klucz `.pem` są odrzucane. Blokady Claude Code w `.claude/settings.json`. Odłożone: Stop hook z szybkimi testami (wróci, gdy testy będą dłuższe), wybór Laravel/Slim nadal czeka na wynik z Getspace (rozstrzygnięty 19.12.2026: Laravel).
- Etap 3: zaliczony 19.12.2026. Fałszywy hosting na wzór cyber_Folks (`infra/fake-hosting/`: SSH na porcie 222 tylko na klucz, `domains/<domena>/public_html`, WordPress 7.2, WP-CLI 3.0.1, rsync, mysqldump, MariaDB w osobnym kontenerze). Moduł `worker/src/worker/ssh.py`: logowanie wyłącznie kluczem, odcisk serwera musi się zgadzać z zapisanym, komendy tylko ze stałych wzorów. `make test-integration`: 4 zielone (odczyt wersji WordPressa = 7.2; obcy odcisk serwera odrzucony; nieznany klucz odrzucony; brak strony zgłoszony, bez awarii). `make test` 8 + 20 zielonych. `make audit` wyłapał 2 podatności w asyncssh 2.22.0, podniesione do 2.24.2, teraz czysto.
- Etap 4: zaliczony 19.12.2026. Kolejka `worker_tasks` z dzierżawą 15 min i limitem 5 prób, API `/api/worker/{lease,tasks/{id}/result,heartbeat}` tylko z podpisem HMAC (`contracts/signing.md`, wspólne wektory testowe w PHP i Pythonie), ochrona przed powtórką (jednorazowy nonce), kontrakt wyników `contracts/result.schema.json`. Worker: pętla co 30–60 s, rejestr hostingów tylko w domu (`WORKER_HOSTINGS`, TOML), każdy błąd zgłaszany do panelu bez szczegółów wewnętrznych. Bramka: `make test` 38 (panel na MariaDB 10.6, jak Getspace) + 42 zielone; odrzucone: brak podpisu, zły podpis, cudzy klucz, czas ±301 s, powtórzony nonce, podmieniona treść, pusty/krótki sekret; przerwane zadanie wraca z próbą 2; spóźniony wynik starej próby → 409; po 5 próbach → `failed`. Dodatkowo `make test-e2e`: panel → worker → SSH → panel z wynikiem WordPress 7.2. `make audit` czysto.
- Etap 5: czeka na worker w domu (sekret `WORKER_SECRET` ustawiamy razem z nim). Migracje na Getspace rozwiązane instalatorem z etapu 6.
- Etap 6: zrobiony 19.12.2026, bramka z testów zaliczona, czeka na wgranie na Getspace. Logowanie przez Laravel Fortify (bez rejestracji, bez resetu hasła mailem, bez passkeys), hasła Argon2id, limit 5 prób/min na logowanie i na kod 2FA, regeneracja sesji po zalogowaniu. Admin bez potwierdzonego 2FA (TOTP, kody zapasowe pokazane raz) widzi tylko stronę ustawienia 2FA. Role `admin`/`client`, klient nie wchodzi na trasy admina (403). Nagłówki bezpieczeństwa i CSP na każdej odpowiedzi, cookie sesji tylko HTTPS na produkcji. Instalator `/instalacja/<INSTALL_TOKEN>` (Getspace nie ma konsoli): pokazuje stan bazy, uruchamia migracje, zakłada pierwszego admina; bez tokenu (min. 32 znaki) zwraca 404. Wygląd: zwykły CSS bez Node, fonty Manrope i Unbounded z własnego serwera (bez Google Fonts). Bramka: `make test` 64 (MariaDB 10.6) + 42 zielone, w tym logowanie, zły login, limit prób, 2FA, kody zapasowe, CSRF (419), role, instalator. Instalacja przećwiczona lokalnie w układzie folderów Getspace na MariaDB 10.6. Wgrany na Getspace 19.12.2026 (instalator, migracje, pierwszy admin). Dodane po wdrożeniu: instalator nazywa przyczynę błędu bazy (bez hasła), konfiguracja 2FA działa na samym telefonie (przycisk do aplikacji i klucz do przepisania).
- Etap 7: zrobiony 19.12.2026, czeka na wgranie. Tabele `clients`, `sites` (domena, skrót = `site_alias` workera, rodzaj), konta klientów przypięte do klienta, dziennik `audit_log` (tylko dopisywanie): logowania, nieudane logowania (sam adres, nigdy hasło), wylogowania, nowi klienci, strony, konta, zlecone sprawdzenia, odmowy dostępu. Admin: lista klientów, karta klienta (strony, „Sprawdź teraz” kolejkuje `site.check`, zakładanie kont), dziennik. Klient: swoje strony i historia sprawdzeń. Cudza strona wygląda jak nieistniejąca (404) i trafia do dziennika. Bramka: test przechodzi po wszystkich trasach z `{client}`/`{site}` i dla każdej klient A dostaje 403/404 do danych klienta B; `make test` 79 (MariaDB 10.6) + 42 zielone, `make audit` czysto, `make zip` zaliczony.
