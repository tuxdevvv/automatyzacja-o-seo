# Wgranie panelu na Getspace (ręcznie, bez SSH)

1. `make getspace` → `dist/panel-getspace.zip` (zawiera świeży `APP_KEY`: nie udostępniaj, nie commituj).
2. DirectAdmin → Subdomeny: utwórz `panel.kopalniastron.pl`.
3. File Manager: wgraj zip do folderu **poza** `public_html` (np. `domains/kopalniastron.pl/panel/`) i rozpakuj.
4. Ustaw katalog główny subdomeny na `.../panel/public`.
   Jeśli DirectAdmin na to nie pozwala: rozpakuj do folderu subdomeny; `.htaccess` w głównym katalogu
   przekieruje wszystko do `public/`, a pliki konfiguracyjne zwrócą 404.
5. PHP subdomeny: 8.3 lub nowsze (Select PHP version).
6. Od razu otwórz `https://panel.kopalniastron.pl/sprawdz-getspace.php`: wynik wklej do `WERYFIKACJE.md`.
   Skrypt kasuje się przy pierwszym otwarciu („Plik skasowany: TAK”).
7. Kontrola: `/` pokazuje stronę startową Laravela, `/up` zwraca 200, `/.env` zwraca 404.
