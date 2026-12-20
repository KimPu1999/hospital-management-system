# Analytics tenant isolation

The recovered endpoint is explicit platform scope and does not accept a fake `platform` tenant UUID. It aggregates platform tables only after platform authorization. Two-tenant negative tests and cache isolation tests are NOT VERIFIED.
