# Kontrakty panel ↔ worker

- `job.schema.json` – zadanie z kolejki (panel → worker). Typy to zamknięta lista.
- `result.schema.json` – wynik zadania (worker → panel); dane wyniku sprawdzane osobno dla każdego typu (`$defs`).
- `signing.md` + `signing-vectors.json` – podpis HMAC każdego żądania workera.

Panel (PHP) i worker (Python) sprawdzają te same pliki z `examples/` i te same wektory podpisu:
każdy plik w `valid/` musi przejść po obu stronach, każdy w `invalid/` musi zostać odrzucony.
Nowy typ zadania = zmiana obu schematów, nowe przykłady i zielone `make test`.
