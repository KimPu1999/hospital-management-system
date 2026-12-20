# Date filters and comparison

The analytics endpoint accepts ISO `from`/`to`, converts to UTC, rejects reversed ranges and limits queries to 366 days. Comparison periods are not implemented; the UI offers reporting period only and does not invent deltas.
