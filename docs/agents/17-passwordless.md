# Passwordless — signing in without a password

**Module:** passwordless · **Package version:** v3 · **Last reviewed:** 2026-09-01
**Switch:** `BASE_TENANT_PASSWORDLESS_ENABLED` (on by default)

## When to use this

When a product wants sign-in that does not start with a password: the password
is the first friction of a sign-up and the first cause of support tickets.

## When NOT to use this

- As a way around the second factor. It is not one, and the code makes sure of
  it — see below.
- For API access. That is a token, not a session — see [18](18-api.md).

---

## API

```php
use Base\Tenant\Facades\MagicLink;

MagicLink::enabled();
MagicLink::request($email, request());     // sends, or silently does nothing
MagicLink::tooManyRequests($email, request());
MagicLink::recordRequest($email, request());
MagicLink::consume($token);                // returns the User, or null
MagicLink::prune(7);
```

| Route | |
|---|---|
| `base-tenant.magic-link.request` | The form. `base-tenant.auth.request-magic-link` |
| `base-tenant.magic-link.show` | GET from the email. Shows a button, spends nothing. Throttled at 10/min |
| `base-tenant.magic-link.consume` | POST behind that button. Spends the token. Throttled at 10/min |

---

## The three rules, each with a test that fails without it

**1. A link never skips the second factor.** `MagicLinkController` checks
`hasTwoFactorEnabled()` and sends the user to the challenge instead of signing
them in. A magic link proves you hold the mailbox — which is precisely the
thing a second factor exists to cover. Signing straight in would turn every
account with 2FA into an account whose 2FA can be skipped from the inbox.

**2. A link works once.** `scopeUsable()` filters on `consumed_at`, and
`consume()` claims the row with a conditional `update` inside a transaction, so
two requests arriving with the same token in the same instant cannot both win.
Read-then-write would let both through.

**3. A link expires.** The same scope filters on `expires_at`. Default is 15
minutes, and short is the point: a link in a mailbox is a key, so the window in
which a leaked mailbox is also a live login should be measured in minutes.

**4. The GET from the email spends nothing.** Mail scanners, link previewers
and antivirus proxies follow a link before the person clicks it. A token spent
on that GET never works for the human — and, for a user without a second
factor, hands the session to the scanner. So `show()` only checks
`MagicLink::isUsable()` and renders a button; the POST to `consume` is what
spends the token. `MagicLinkTest` asserts the GET leaves `consumed_at` null.
A spent or expired link renders the same page with the reason and a button to
ask for another — not a flash to the login screen, which is a Livewire
component and would never show it.

---

## What the endpoint must not reveal

`request()` returns nothing whether or not the address belongs to anybody, and
the screen prints the same sentence either way. Answering differently turns the
form into a way of asking the product "is this person a customer of yours?",
which is a disclosure with no upside.

The rate limit is **per address and per IP**. Limiting only the IP lets one
person behind a large NAT lock out a whole office; limiting only the address
lets one machine walk a list of them.

The token is stored hashed (`MagicLink::fingerprint()`). The raw value exists
only in the email. `MagicLinkNotification` is mail-only and never lands in the
database notification list, because the bell is somewhere a shoulder-surfer
can read.

---

## Codes by email

```php
use Base\Tenant\Facades\EmailCode;

EmailCode::enabled();                       // passwordless module + email_codes.enabled
EmailCode::request($email, request());      // sends only if the rule says email_code; silent otherwise
EmailCode::canSignInWithCode($user);
EmailCode::send($user, EmailLoginCode::PURPOSE_SECOND_FACTOR, request());
EmailCode::verify($user, $code, $purpose);  // true once; counts wrong guesses
EmailCode::tooManyRequests($email, request());
EmailCode::recordRequest($email, request());
EmailCode::prune(7);                        // runs inside k2labs-base:prune-sessions
```

| Route | |
|---|---|
| `base-tenant.email-code.login` | `/login/code`. Email, then the six digits. `base-tenant.auth.email-code-login` |

Six digits, stored in `EmailLoginCode` as an HMAC keyed with the app key and
the user (six digits are a small space; a plain hash would be reversed in a
moment). Ten minutes of life, five guesses per code, a new code voids the
previous one, a 60-second resend cooldown and an hourly ceiling per address
and per IP. Config lives in `base-tenant.passwordless.email_codes`.
`EmailCodeNotification` is mail only and translated, like the magic link.

**Who gets a code is decided by the security rule, not by the form.**
`request()` only mails somebody whose resolved rule has
`login_method = email_code` (see [16](16-security.md)); everybody else gets
the same "if that address can sign in with a code" sentence and nothing is
sent. Otherwise the form would be a way around the password of every account.
The other way round holds too: `LoginForm` refuses a right password from
somebody whose rule says `email_code`.

**A code proves the mailbox, not the second factor.** A user with TOTP who
signs in with a code still goes to the challenge, exactly like the magic link.

**As a second factor.** When the resolved rule requires one and its
`allowed_methods` includes `email_code`, a password sign-in from somebody
without an authenticator mails a `second_factor` code and the challenge
(`TwoFactorChallenge`) asks for it. Somebody with TOTP is offered "email me a
code instead". A login code and a second-factor code are not interchangeable.
Such a user is never "overdue": the mailbox needs nothing set up.

**`skip_email_verification`.** When the rule says so, a valid code sets
`email_verified_at`, so a person who signs in with a code never meets a
separate verification email — and the `verified` middleware lets them in.

---

## Passkeys

```php
use Base\Tenant\Facades\Passkey;

Passkey::creationOptions($user);       // registration ceremony
Passkey::requestOptions();             // sign-in ceremony, no user needed
Passkey::register($user, $json, $options, $name, $host);
Passkey::verify($json, $options, $host);   // returns the Passkey, or null
Passkey::optionsToJson($options);      // never json_encode() them yourself
```

Built on `web-auth/webauthn-lib`. The library owns the cryptography; the flow
is ours, so a passkey sign-in lands in the same place as every other one and
obeys the same account rules.

**A passkey still respects an enforced second factor.** Same rule as the magic
link, and deliberately conservative: the account's administrator asked for a
second factor and this flow is not where that decision gets revisited. A
passkey with user verification arguably *is* two factors — refining that on
`uvInitialized` is a known improvement and is **not** done.

**The relying party is the application host, never a customer's domain.** A
credential is bound to the origin it was created on, so moving the relying
party per tenant would invalidate every key the moment somebody changed their
domain. `relying_party_id` overrides it; nothing derives it from the request.

**Options are serialised by the library, never by `json_encode()`.** The
challenge and the user id are raw bytes; encoding them as PHP strings produces
malformed UTF-8. And note `Illuminate\Http\JsonResponse` puts `$options`
where Symfony puts `$json` — passing `true` in fourth position double-encodes.

**The challenge lives in the session between the two halves of a ceremony.** A
challenge the server does not remember is a challenge the attacker can choose.

**Attestation is `none` only.** Verifying a chain means shipping and updating
the FIDO metadata service, and the answer it gives — which make of
authenticator is this — is not something this product acts on.

The login screen (`base-tenant.auth.login`) offers both entry points: a
"sign in with a passkey" button that runs the assertion ceremony against
`passkeys.login-options` and `passkeys.login`, and a link to the magic-link
form. Each appears only when its switch is on and its routes exist.

Both ceremonies live in one place: `<x-base-tenant::passkeys-script />`
pushes `window.baseTenantPasskeys` (`supported()`, `register()`, `login()`)
into the `scripts` stack once per page. The Alpine components on the login
and profile screens only hold state and translate errors; the base64url
plumbing, the CSRF header and the payload shape are not repeated, because two
copies of that drifting apart is the usual reason a passkey flow silently
fails. A server refusal arrives as an error named `ServerError` carrying the
translated message; `NotAllowedError` is the person closing the dialog.

The screen is `base-tenant.profile.passkeys`, embedded in the profile: it owns
the list, the naming and the removal, while registration itself is a browser
ceremony over the JSON endpoints. `Passkey` carries no global scope — it
belongs to a person, not to an account — so the screen scopes to the signed-in
user by hand, and there is a test that one user cannot remove another's.

`excludeCredentials` carries what the user already has, so re-registering the
same authenticator says so instead of silently creating a second credential
the user cannot tell from the first.

### Not verified against a real authenticator

The ceremonies are wired against the library's API and the tests cover option
generation, scoping, ownership, the routes and rejection of malformed input.
**They do not cover a real attestation or assertion from a real device** — that
needs fixtures from actual hardware. Treat passkeys as untested end to end
until somebody has registered and used one on a real browser. This belongs in
the product's "not verified" list, not in a feature table.

---

## Related

Everything here is subject to the account's own rules — see
[16](16-security.md). A magic link cannot be used to sidestep enforced 2FA, and
the IP allowlist applies to the session it creates like any other.

---

## Do not

| Do not | Do instead |
|---|---|
| Sign a user in straight from `consume()` | Check `hasTwoFactorEnabled()` first |
| Spend the token on the GET from the email | Show a button; spend it on the POST |
| Tell the caller whether the address exists | Return the same answer either way |
| Store or log the raw token | `MagicLink::fingerprint()` |
| Lengthen the TTL to "make support easier" | Let them request another link |
| Rate limit by IP only | Both, as `tooManyRequests()` does |
| `json_encode()` ceremony options | `Passkey::optionsToJson()` |
| Derive the relying party from the request host | Configure it; a passkey is bound to one origin |
| Query `Passkey` without scoping to the user | It has no global scope; scope it |
