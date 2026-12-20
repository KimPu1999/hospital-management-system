# Sanctum and CSRF

The frontend API client obtains `/sanctum/csrf-cookie` before mutations and sends `X-XSRF-TOKEN`; credentialed requests use cookies. No CSRF bypass was introduced. Real browser CSRF, CORS-origin and suspended-session tests are not verified in this step.
