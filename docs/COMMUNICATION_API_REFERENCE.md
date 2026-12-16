# Communication API Reference

Protected communication endpoints use `/api/v1` for notifications, templates, provider delivery, clinical alerts, conversations, support, complaints, feedback, CMS, media and knowledge base. Public read-only content uses `/api/v1/public` and excludes unpublished/restricted records.

The current controller is a safe adapter boundary. Production enablement must add Form Requests, policies, API resources, domain event listeners, idempotent queue jobs, webhook verification, Reverb channels, Redis queue configuration and OpenAPI contracts.
