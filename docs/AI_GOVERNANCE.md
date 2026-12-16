# Governed AI Foundation

AI requests require a signed service context, tenant/user identity, approved purpose, capability, model and prompt policy. High-risk clinical capabilities are disabled by default. Generated drafts are never clinical or financial truth and require human review/signing; AI cannot directly modify clinical, financial, inventory or payroll records.

The FastAPI service is internal-only and provider-neutral. It returns not-configured responses until service credentials, approved adapters, retrieval sources, evaluations and monitoring are configured.
