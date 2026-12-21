-- Phase 34 concurrency hardening: one active canonical queue entry per
-- appointment, regardless of which queue is being used.
CREATE UNIQUE INDEX IF NOT EXISTS queue_entries_active_appointment_unique_idx
    ON queue_entries (appointment_id)
    WHERE appointment_id IS NOT NULL
      AND status IN ('waiting', 'called', 'recalled', 'deferred');
