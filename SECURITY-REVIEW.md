# Security Review

## Summary

The DVC authentication call chain is a reasonable framework skeleton, but
following the documented application overrides literally is not adequately
secure. Applications must add explicit role checks, login-time session-ID
rotation, CSRF and origin validation, POST-only logout, and complete cookie and
singleton cleanup before broad deployment.

CSRF protection is accurate as the next framework-wide security implementation.
Login session-ID rotation should be implemented with it or as a separate
security prerequisite.

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | [src/bravedave/dvc/user.php](src/bravedave/dvc/user.php), [.github/AUTHENTICATION.md](.github/AUTHENTICATION.md) | 36-38; 73-82 | The sample application user and administrator chain has no explicit role check. The inherited `user::isadmin()` implementation returns `valid()`, so every authenticated account is treated as an administrator. | 9/10 |
| 2 | 🟠 HIGH | [src/bravedave/dvc/session.php](src/bravedave/dvc/session.php), [src/bravedave/dvc/views/docs/Authentication.md](src/bravedave/dvc/views/docs/Authentication.md) | 76-101; 117-124 | Login writes `userID` without explicitly rotating the PHP session ID. Rotation is startup/time gated rather than guaranteed at authentication. | 8/10 |
| 3 | 🟡 MEDIUM | [src/bravedave/dvc/views/docs/Authentication.md](src/bravedave/dvc/views/docs/Authentication.md), [src/bravedave/dvc/controller.php](src/bravedave/dvc/controller.php) | 97-129; 126-143 | Login and state-changing POST requests have no session-bound CSRF token or origin validation. | 9/10 |
| 4 | 🟡 MEDIUM | [src/bravedave/dvc/controller.php](src/bravedave/dvc/controller.php) | 987-996 | Logout is reachable through a GET route, allowing navigation-based cross-site logout. | 7/10 |
| 5 | ⚪ LOW | [src/bravedave/dvc/session.php](src/bravedave/dvc/session.php) | 160-173 | Logout destroys server-side session data but does not explicitly expire the session cookie or reset every application singleton. | 6/10 |

## Review Scope

Reviewed the controller validation chain, application user examples, session
handling, login and logout paths, administrator checks, BWUI cookie behavior,
and CSRF/origin coverage.

No exploitable SQL injection or direct session restoration bypass was claimed by
this review. The findings above concern missing application security controls
and framework-wide request protection.
