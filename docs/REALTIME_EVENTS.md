# Real-time events

Reverb/Redis events should be dispatched after database commit with sequence/version metadata, reconnection and missed-event recovery. WebSocket state is never authoritative over the database. Live Reverb is not configured in this environment.

