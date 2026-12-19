# Wgranie panelu na Getspace (ręcznie, bez SSH)

Getspace (sprawdzone 19.12.2026): subdomena ma własny folder `domains/panel.kopalniastron.pl/`.
Aplikacja leży w `panel/` (poza katalogiem publicznym), a w `public_html/` jest tylko cienki `index.php`,
CSS i fonty.

## Pierwsza instalacja
1. `make getspace-install` → `dist/panel-getspace.zip` (z nowym `.env`: świeży `APP_KEY` i `INSTALL_TOKEN`;
   nie udostępniaj, nie commituj) i `dist/public_html-getspace.zip`. Skrypt wypisuje adres instalatora.
2. DirectAdmin → MySQL Management: utwórz bazę i użytkownika (zapisz nazwę bazy, użytkownika, hasło).
3. File Manager: wyczyść `panel/` i `public_html/` (stare pliki zjadają limit inode'ów).
   Wgraj i rozpakuj `panel-getspace.zip` w `panel/`, a `public_html-getspace.zip` w `public_html/`.
4. W `panel/.env` wpisz `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` z punktu 2.
5. Otwórz adres instalatora: „Uruchom migracje”, potem załóż pierwszego admina (hasło min. 12 znaków).
6. Usuń z `panel/.env` całą linię `INSTALL_TOKEN=...` (instalator zaczyna zwracać 404).
7. Zaloguj się na `/login`, zeskanuj kod QR w aplikacji (Google Authenticator, Aegis, 1Password),
   wpisz kod i zapisz kody zapasowe w menedżerze haseł.
8. Kontrola: `/.env` zwraca 404, `/up` zwraca 200, bez logowania `/admin` przekierowuje na `/login`.

## Aktualizacja
1. `make getspace` → paczki bez `.env`.
2. W `panel/` podmień wszystko poza `.env` i `storage/`; `public_html/` podmień w całości.
3. Jeśli wersja ma nowe migracje: dopisz tymczasowo `INSTALL_TOKEN` (min. 32 losowe znaki) do `.env`,
   otwórz instalator, uruchom migracje, usuń linię.
