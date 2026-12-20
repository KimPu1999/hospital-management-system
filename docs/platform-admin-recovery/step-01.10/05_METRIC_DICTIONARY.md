# Metric dictionary

`total` is the current authoritative source row count. `active` uses `is_active=true` or `status=active` only where the source has that field. `created_in_period` counts source `created_at` inside the selected UTC interval. All metrics include an availability status and source cutoff. These definitions are returned by the API and are not duplicated as financial formulas in the frontend.
