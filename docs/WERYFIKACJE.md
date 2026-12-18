# Etap 1: weryfikacje (stan 18.12.2026)

## Potwierdzone
- **Laravel mieści się na Getspace.** Laravel 13.48 + Livewire 4.4 bez pakietów deweloperskich to 8 217 plików i katalogów, `vendor` 56 MB. Regulamin Getspace: limit 100 000 lub 200 000 plików, zależnie od planu. Ile zajmują obecne strony, trzeba jeszcze odczytać.
- **Regulamin Getspace 2.2.11:** konto może zostać zawieszone bez uprzedzenia za nietypowy wzrost CPU. Dlatego panel nie skanuje i nie woła AI.
- **Claude API:** Sonnet 5.5 i Haiku 5.5 obsługują structured outputs oraz citations, ale nie obu naraz. Cache od 512 tokenów. Długość tytułów i opisów sprawdza nasz kod.
- **cyber_Folks:** SSH od pakietu RUN wzwyż, port 222, I/O 10 MB/s, `exec` w PHP na żądanie.
- **cyber_Folks RUN w praktyce** (notatki z wcześniejszego wdrożenia, bez nowego łączenia): logowanie kluczem i `rsync` działają. Jedyny klucz na tym komputerze to ed25519, więc ten typ najpewniej jest przyjmowany.

## Getspace: sprawdzone 19.12.2026 (`sprawdz-getspace.php` na `panel.kopalniastron.pl`)
- [x] **PHP 8.3.38 na LiteSpeed.** Wszystkie wymagane rozszerzenia są (ctype, curl, dom, fileinfo, filter, gd, iconv, intl, mbstring, openssl, pdo_mysql, session, sodium, tokenizer, xml, zip). **Argon2id: tak.**
- [x] **`proc_open` i `exec` wyłączone.** Panel nie uruchamia żadnych komend systemowych: wszystko, co ich wymaga, robi worker. Nie używać `runInBackground()` w harmonogramie Laravela.
- [x] `symlink`: tak; `mail`: tak; `open_basedir` ustawione (aplikacja w `../panel` działa, więc jest w dozwolonych ścieżkach).
- [x] Limity: `memory_limit` 768M, `max_execution_time` 30 s, `upload_max_filesize` 64M, `post_max_size` 128M. Każde żądanie panelu musi się zmieścić w 30 s, więc nic ciężkiego w żądaniu WWW.
- [x] Zapis poza folderem publicznym: tak (`storage/` w `../panel`).
- [x] Subdomena ma własny folder `domains/panel.kopalniastron.pl/` z `public_html/`. Rozwiązanie: aplikacja w `panel/`, w `public_html/` cienki `index.php` (`infra/getspace/index.php`). Strona startowa, `/up` działają.
- [x] Rozpakowanie zipa 27 MB / ~15 tys. plików w File Managerze: działa.
- [x] **I-węzły: 63 499 zajęte** (razem z panelem, ~15 tys.). Panel DirectAdmin nie pokazuje limitu; regulamin: 100 000 lub 200 000. Przy 100 000 zapas to ~36 tys.: aktualizacja panelu musi podmieniać pliki, a nie trzymać drugiej kopii obok. Do potwierdzenia: limit Twojego planu (faktura/opis pakietu).
- [x] **Baza: MariaDB 10.6.28**, tryb SQL ze `STRICT_TRANS_TABLES`, połączenie przez `localhost`. Testy panelu z bazą mają chodzić na `mariadb:10.6`, nie na nowszej.
- [x] Dysk, transfer, liczba baz, maile: bez ograniczeń.
- [ ] PHP w cronie (czy CLI też ma wyłączone `exec`): sprawdzimy przy etapie z harmonogramem.

## Czeka na sprawdzenie: cyber_Folks (konto testowe, nigdy konto klienta)
- [ ] `infra/sprawdzenia/cyberfolks.sh`: rsync, git, wp, mysqldump, wersje PHP
- [ ] `public_html` jako symlink, czyszczenie LSCache
- [ ] limity prób SSH: pytanie do supportu

## Później
- Odpytywanie co 30–60 s przez 24 h: etap 5.
- Konto serwisowe w Search Console: etap 17.

## Decyzja
**Laravel** (19.12.2026): działa na Getspace bez konsoli. Slim odpada.
