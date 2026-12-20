# Analytics architecture

Available platform analytics are derived at request time from existing PostgreSQL tables: organizations, tenants, hospitals, branches, departments, users, onboarding applications and tenant subscriptions. The endpoint returns metric status, definitions, source cutoff and creation trends. No competing warehouse or aggregate engine was created.
