# Phase 26 — Analytics Architecture

Analytics is a derived read layer: authoritative clinical, accounting, inventory, HR and patient systems remain unchanged. Metadata records define data sources, metric formulas, versions, lineage, pipeline runs, quality issues, dashboards, reports, forecasts and reconciliation scope. Tenant and hospital scope must be enforced during extraction, storage, query, cache, export and realtime delivery.
