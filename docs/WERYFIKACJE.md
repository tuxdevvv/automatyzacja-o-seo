# Etap 1: weryfikacje (stan 18.12.2026)

## Potwierdzone
- **Laravel mieści się na Getspace.** Laravel 13.48 + Livewire 4.4 bez pakietów deweloperskich to 8 217 plików i katalogów, `vendor` 56 MB. Regulamin Getspace: limit 100 000 lub 200 000 plików, zależnie od planu. Ile zajmują obecne strony, trzeba jeszcze odczytać.
- **Regulamin Getspace 2.2.11:** konto może zostać zawieszone bez uprzedzenia za nietypowy wzrost CPU. Dlatego panel nie skanuje i nie woła AI.
- **Claude API:** Sonnet 5.5 i Haiku 5.5 obsługują structured outputs oraz citations, ale nie obu naraz. Cache od 512 tokenów. Długość tytułów i opisów sprawdza nasz kod.
- **cyber_Folks:** SSH od pakietu RUN wzwyż, port 222, I/O 10 MB/s, `exec` w PHP na żądanie.
- **cyber_Folks RUN w praktyce** (notatki z wcześniejszego wdrożenia, bez nowego łączenia): logowanie kluczem i `rsync` działają. Jedyny klucz na tym komputerze to ed25519, więc ten typ najpewniej jest przyjmowany.

## Czeka na sprawdzenie: Getspace
- [ ] wersja PHP, rozszerzenia, Argon2id, limity: `infra/sprawdzenia/getspace.php`
- [ ] obecna liczba plików na koncie i limit planu
- [ ] folder strony dla `panel.kopalniastron.pl` poza `public_html`; jeśli nie: cienki `index.php`
- [ ] PHP w cronie i wersja bazy
- [ ] rozpakowanie dużego zipa w File Managerze

## Czeka na sprawdzenie: cyber_Folks (konto testowe, nigdy konto klienta)
- [ ] `infra/sprawdzenia/cyberfolks.sh`: rsync, git, wp, mysqldump, wersje PHP
- [ ] `public_html` jako symlink, czyszczenie LSCache
- [ ] limity prób SSH: pytanie do supportu

## Później
- Odpytywanie co 30–60 s przez 24 h: etap 5.
- Konto serwisowe w Search Console: etap 17.

## Decyzja
Wstępnie **Laravel**. Ostatecznie po wyniku z Getspace; plan B to Slim.
