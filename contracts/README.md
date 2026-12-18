# Kontrakty panel ↔ worker

`job.schema.json` opisuje zadanie z kolejki. Panel (PHP) i worker (Python) walidują
te same przykłady z `examples/`: każdy plik w `valid/` musi przejść po obu stronach,
każdy w `invalid/` musi zostać odrzucony. Nowy typ zadania = zmiana schematu,
nowy przykład i zielone `make test`.
