# Authentication

This document describes the framework-level BWUI authentication coordination
provided by DVC. Applications remain responsible for the complete login,
authorization, session, and credential-policy flows.

## Authentication Decision Chain

Authentication in DVC starts with the controller's `RequireValidation` setting.
For protected controllers, `RequireValidation` is expected to be enabled and
controller construction calls `currentUser::valid()`. A false result calls
`authorize()` and does not proceed as an authenticated request.

The framework call chain is:

```text
controller
  -> currentUser::valid()
  -> currentUser::user()
  -> application-level \user instance
  -> \user::valid()
```

The stock framework implementations are intentionally non-secure placeholders:

- `bravedave\dvc\user::valid()` returns `true`.
- `bravedave\dvc\currentUser::valid()` delegates to `self::user()->valid()`.
- `bravedave\dvc\currentUser::user()` constructs `new \user`, so applications
  must provide their own application-level `src/app/user.php` class.

An application derives that chain to establish authentication:

```php
// src/app/user.php
class user extends bravedave\dvc\user {
  public function __construct() {
    if ($this->id = (int)\bravedave\dvc\session::get('userID')) {
      $dao = new users\dao\users;
      if ($dto = $dao->getByID($this->id)) {
        if ($dto->active) {
          $this->id = (int)$dto->id;
          $this->name = $dto->name;
        } else {
          $this->id = 0;
        }
      } else {
        $this->id = 0;
      }
    }
  }

  public function valid(): bool {
    return $this->id > 0;
  }
}
```

Applications can also derive `src/app/currentUser.php` from
`bravedave\dvc\currentUser` when they need application-specific `valid()`,
`id()`, `name()`, `isadmin()`, or singleton reset behavior:

```php
// src/app/currentUser.php
class currentUser extends bravedave\dvc\currentUser {
  public static function valid(): bool {
    return self::user()->valid();
  }

  public static function reset(): void {
    self::$instance = null;
  }

  public static function isadmin(): bool {
    return (bool)self::user()->isadmin();
  }
}
```

Call the application-level `currentUser::reset()` after login and logout so the
singleton does not retain an authentication state from before the session
changed. The stock framework `currentUser` facade does not provide `reset()`;
applications that need to reset cached current-user state must implement it.

Do not modify `bravedave\dvc\user::valid()` or
`bravedave\dvc\currentUser::valid()` to perform application policy. Derive
application classes and keep framework defaults usable for undecided or
fallback applications. Public routes can opt out of the protected-controller
check with `RequireValidation = false`, or invoke `currentUser::valid()` explicitly
when an individual action needs authentication.

## BWUI Credentials

`bravedave\dvc\bwui` stores browser authentication credentials in the `bwui`
table. `getByUID()` retains backward-compatible lookup-or-create behavior.
Authentication restoration must use `getByUIDExisting()` so a missing or revoked
credential is not recreated as a side effect of restoration.

The BWUI identifier must be a valid MD5-style string. The framework stores it
in the credential `key` field and maintains the `_bwui` cookie. The cookie is
`Secure` and `HttpOnly`: browsers send it on eligible requests, but JavaScript
cannot read it through `document.cookie`.

## Expiry

Applications can opt into server-side authentication expiry with:

- `auth_expires`
- `getByUIDExisting()`
- `setAuthExpires()`
- `getAuthExpires()`
- `revoke()`

Missing or zero expiry values are application policy decisions. Do not interpret
an absent value as an accepted restoration; the CMS restoration path requires a
valid positive expiry. Restoring a credential does not renew or extend its expiry.

Use `setAuthExpires()` only for an existing credential. It can clear an expiry
with zero but rejects negative values. `revoke()` removes the credential record.

## Strong Authentication Assurance

`strong_auth_user_id` records the user for whom successful strong authentication
issued assurance on a particular BWUI credential. It defaults to zero for legacy
and password-only rows.

A positive marker is usable only when it matches both:

1. the BWUI record's `user_id` binding, and
2. the currently loaded user.

Call `bindUserAuthentication()` to update the credential binding, username,
location, password/hash data, expiry, and strong-authentication marker together.
The method accepts strong assurance only when `strongAuthUserId` equals the bound
user ID; otherwise it stores zero.

Legacy `setUser()` and `setUserID()` calls invalidate the marker. An independent
rebind must not retain or create stale assurance.

## MariaDB Coordination

Fresh issuance, restoration, and logout can be serialized across processes with:

```php
(new \bravedave\dvc\bwui)->withAuthLock($uid, function () {
  // Complete the issuance, restoration, or logout operation.
});
```

`withAuthLock()` uses a database-scoped MariaDB/MyISAM `GET_LOCK`/`RELEASE_LOCK`
advisory lock. The lock name combines the selected database name and a SHA-256
hash of the BWUI identifier.

The method requires the DVC MariaDB `db` backend. It fails explicitly for SQLite
and unsupported database paths rather than pretending that coordination occurred.
Callers that do not opt into this method retain the existing lookup behavior.

Applications should hold the lock around the complete cross-step operation:
lookup or issuance, binding and expiry updates, and logout or revocation.

## Validation

Test authentication coordination against the effective database backend and
application authentication policy:

- Existing credentials are restored without being recreated.
- Missing and revoked credentials are rejected.
- Expired credentials are not restored and expiry is not renewed by restoration.
- Strong-assurance markers match both credential and loaded-user bindings.
- Legacy rebinding invalidates stale strong assurance.
- `_bwui` remains `Secure` and `HttpOnly`.
- MariaDB applications coordinate issuance, restoration, and logout.
- SQLite and unsupported database paths fail explicitly rather than silently
  claiming lock coordination.

Sources: [BWUI implementation](../src/bravedave/dvc/bwui.php),
[BWUI regression tests](../tests/test-bwui-expiry.php).
