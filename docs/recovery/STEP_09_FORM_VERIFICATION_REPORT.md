# Phase 09 form verification

Source scan found 10 `<form>` elements in the hospital frontend/components. Hospital login now validates and calls `/api/v1/auth/login`; patient login now calls the patient-auth endpoint and surfaces its configured-service response. Other forms require endpoint-specific implementation and are not marked complete. Runtime submission verification is **BLOCKED** by missing Composer dependencies.
