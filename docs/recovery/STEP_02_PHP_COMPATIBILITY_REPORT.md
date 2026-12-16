# Recovery Step 02 — PHP Compatibility Report

## Runtime inventory

- PHP: **PASS**, 8.5.6 at `/usr/local/opt/php/bin/php`
- Composer: **PASS**, 2.9.8
- Loaded php.ini: `/usr/local/etc/php/8.5/php.ini`
- PostgreSQL extensions: **PASS**, `PDO`, `pdo_pgsql`, `pgsql`
- Required baseline extensions observed: ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, pcre, session, tokenizer, xml, zip, sodium
- Feature extensions observed: intl, bcmath, gd, pcntl, sockets
- PhpRedis: not loaded; Predis is selected in the manifest

`composer check-platform-reqs` could not execute because no lockfile exists. Therefore package-specific compatibility is **NOT VERIFIED**, despite the local PHP extension inventory being suitable for the declared PDO PostgreSQL baseline.

## Files modified

- `backend/composer.json` — declared PHP/extensions and Laravel package constraints.
- `backend/artisan` — corrected Laravel/Symfony namespaces.

No PHP installation, php.ini, TLS verification, or unrelated global configuration was changed.
