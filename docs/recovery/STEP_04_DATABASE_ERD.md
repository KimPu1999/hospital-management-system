# MEDICORE Recovery Step 04 — Database ERD

Status: PASS for catalog-derived relationships; NOT VERIFIED for Laravel relationship behavior.

The authoritative schema contains 4,245 actual foreign keys. The following is a deliberately scoped Mermaid view of actual core relationships, not a claim that it represents all 1,844 tables:

```mermaid
erDiagram
  tenants ||--o{ organizations : owns
  tenants ||--o{ hospitals : scopes
  organizations ||--o{ hospitals : contains
  hospitals ||--o{ branches : contains
  tenants ||--o{ patients : scopes
  tenants ||--o{ practitioners : scopes
  users ||--o{ practitioners : account
  tenants ||--o{ appointments : scopes
  patients ||--o{ appointments : books
  practitioners ||--o{ appointments : serves
  appointments ||--o{ encounters : creates
  patients ||--o{ encounters : has
  practitioners ||--o{ encounters : leads
```

The edges above were read from `information_schema` after migration execution. Full table and column catalogs are in [STEP_04_TABLE_INVENTORY.md](STEP_04_TABLE_INVENTORY.md) and [STEP_04_DATA_DICTIONARY.md](STEP_04_DATA_DICTIONARY.md).

