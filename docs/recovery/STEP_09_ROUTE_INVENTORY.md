# Phase 09 route inventory

`backend/routes/api.php` contains 202 explicit `Route::get/post/patch/put/delete` declarations by source scan, under `/api/v1`. Health/version routes are public; operational routes are grouped behind `auth:sanctum`. Frontend route pages were counted separately in `STEP_09_PAGE_INVENTORY.md`.

PASS: route source is present and frontend API base URLs are configurable. BLOCKED: route execution and route:list verification require Composer dependencies.
