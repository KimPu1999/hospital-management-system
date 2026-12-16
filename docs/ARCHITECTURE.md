# Architecture
MEDICORE uses a modular Laravel monolith with shared-database tenant isolation. Web clients are separate Next.js App Router applications. Future FHIR, PACS, and payments integrations remain explicit boundaries and are not operational in Phase 01.

