# Phase 23 — Patient Portal Architecture

The patient portal is a controlled experience boundary over existing MEDICORE identity, MPI, clinical, scheduling, billing, insurance, messaging and notification services. It does not create a second clinical database or expose unrestricted staff APIs.

Access requires an authenticated portal account, an explicitly verified patient link, an active patient context, applicable consent/release policy and tenant scope. Delegate access is scoped and revocable. Patient-visible documents use private short-lived grants; payment and push-provider references are stored without provider secrets.
