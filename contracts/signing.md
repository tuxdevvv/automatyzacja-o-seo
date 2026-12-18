# Podpis żądań worker → panel

Każde żądanie workera do `/api/worker/*` ma trzy nagłówki:

| Nagłówek | Zawartość |
|---|---|
| `X-Worker-Timestamp` | czas Unix w sekundach |
| `X-Worker-Nonce` | losowy UUID v4, nowy dla każdego żądania |
| `X-Worker-Signature` | HMAC-SHA256 (hex, małe litery) z tekstu poniżej, kluczem `WORKER_SECRET` |

Podpisywany tekst (linie łączone znakiem `\n`):

```
<timestamp>
<nonce>
<METODA wielkimi literami>
<ścieżka bez domeny i bez query, np. /api/worker/lease>
<SHA-256 hex surowej treści żądania (pusta treść też ma skrót)>
```

Panel odrzuca żądanie (401), gdy: brakuje nagłówka, czas różni się od zegara panelu o więcej niż 300 s,
nonce był już użyty, podpis się nie zgadza (porównanie w stałym czasie) albo `WORKER_SECRET` jest pusty
lub krótszy niż 32 znaki. `signing-vectors.json` to przykłady, które obie strony liczą w testach.
