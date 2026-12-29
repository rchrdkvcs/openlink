# Use Fortify for authentication

Openlink carried its own controllers for sign-in, registration, password reset, email verification, password confirmation and two-factor authentication. They came from an early starter kit and had to be maintained by hand, and two-factor authentication had no recovery codes. Laravel Fortify is the backend the current Vue starter kit uses, so Openlink uses it too and keeps only what is specific to the product.

## Decisions

- **Product rules live in actions and responses.** Registration modes, invite links and first-user bootstrap stay in `CreateNewUser` and `AccountRegistration`. OAuth sign-in (ADR 0009) keeps its own controller and hands accounts with confirmed two-factor authentication to Fortify's challenge.
- **Application host only.** Fortify routes are bound to the application host, so workspace domains never serve authentication pages.
- **Password confirmation protects two-factor settings.** Showing the setup key, showing recovery codes, and turning two-factor authentication on or off require a recently confirmed password. Accounts created through OAuth may have no password; they skip the confirmation because there is nothing to confirm.
- **Existing secrets are re-encrypted.** Fortify stores the secret in a different encrypted format. The migration converts it, so users keep their authenticator app. They have no recovery codes until they generate them.
- **Mail failures do not block accounts.** The verification email is sent after the registration response, and a failed resend is shown on the verification page.
- **Passkeys stay off.** Fortify supports them, but they are a new sign-in method and need their own decision.
