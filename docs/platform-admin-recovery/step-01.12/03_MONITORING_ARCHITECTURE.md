# Monitoring Architecture

The implemented overview separates presentation from bounded probes: the controller performs only `SELECT 1`, Redis `PING`, optional database-queue counts and native host readings. It is read-only and returns freshness, source and safety metadata. Background collection, metric persistence, alert evaluation, notification delivery and incident workflows remain unconfigured.
