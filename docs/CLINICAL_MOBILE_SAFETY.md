# Clinical Mobile Safety

Clinical writes require authenticated staff, an active device/session, selected hospital context, professional privilege, verified patient identity, assignment, encounter context, record version and server-side lifecycle validation. Offline data can be a draft only; it cannot confirm a medication administration, safety release, clinical signature or high-risk transition.

The API boundary returns safe empty/error responses while services are disconnected and never fabricates patient, medication, vital-sign, diagnosis, order or result facts.
