# Modern PHP development acceptance

The development package accepts PHP 8.4, 8.5 and 8.6 after verification on
8.4.28, 8.5.13 and 8.6.0 on Linux with MariaDB 11.8.9. Package identity,
installation directory and the conflict with `fuel/auth` remain unchanged.

## Logout and session-bound CSRF

With the remastered core's opt-in `security.csrf_mode = 'session'`, both
Simpleauth and Ormauth now force session rotation on logout. Login already
rotates the session. This invalidates the prior authentication context's CSRF
token for the resulting session. Legacy CSRF mode preserves the existing
logout session-id behavior. Existing controllers and Auth API calls remain
valid.

These drivers authenticate through Fuel's default session. Leave
`security.csrf_session` unset/null with them; a separately named CSRF session
would not follow their authentication lifecycle.

This is not server-side revocation of every in-flight stale session snapshot or
captured encrypted cookie. Read the core's `docs/session-csrf.md` before enabling
the stronger mode. Custom application logout implementations must also rotate
or destroy their session as documented there.

## Evidence and limits

The core repository's `tools/verify-companions.php` passed 30 Simpleauth and
32 Ormauth checks on each runtime. It creates a synthetic application through
the production Fuel bootstrap and uses real file sessions and database tables.
Coverage includes creation, duplicate/invalid account rejection, correct/wrong
passwords, password changes, login/logout, session-id/CSRF changes, legacy
logout behavior, uncached PDO results, group relations and EAV metadata.

The existing salted PBKDF2 password scheme is unchanged. Remember-me,
OAuth/Opauth, every ACL combination and application authorization policies are
not covered by this fixture. Development compatibility is not a stable release
acceptance or a promise that every historical application needs no migration.
See the core's `docs/companion-acceptance.md` for commands and exact scope.
