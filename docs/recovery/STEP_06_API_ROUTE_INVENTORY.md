# MEDICORE Recovery Step 06 — API Route Inventory

Status: PARTIAL / NOT VERIFIED at runtime.

The route file contains 204 route declarations in `backend/routes/api.php`, centered under `/api/v1/`. Health/version routes are public; application routes are inside `auth:sanctum`. The priority routes now include explicit tenant-scoped workspace, patient, and appointment handlers before generic resource loops.

`php artisan route:list` could not be executed because `backend/vendor/autoload.php` is absent. Duplicate/generic route behavior therefore remains to be verified after Composer installation.

