# CSRF Recovery Report

Frontend fetch initializes `/sanctum/csrf-cookie`, includes credentials and sends decoded `X-XSRF-TOKEN` on mutations. The request does not bypass CSRF. CSRF cookie initialization returned HTTP 204. A full browser 419 test was NOT VERIFIED because browser automation was unavailable.
