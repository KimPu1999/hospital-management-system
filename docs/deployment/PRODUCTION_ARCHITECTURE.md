# Production Architecture

Phase 29 prepares three profiles: local/demo, standard hospital production and enterprise multi-hospital. The actual profile must be selected from workload, legal, budget, RPO/RTO and operations evidence. No cloud resource, DNS, certificate or billable infrastructure is provisioned by this repository change.

Production requires isolated networks, managed PostgreSQL HA, private Redis, private object/PACS storage, horizontally scalable application/worker services, monitored integration gateways and encrypted offsite backups.
