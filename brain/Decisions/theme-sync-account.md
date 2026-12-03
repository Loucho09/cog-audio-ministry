# Theme sync with the account
Status: decided (2026-12-03, by Claude overnight, per reviewer finding on `feature/account-settings`)
Feature: [[account-settings]]

Decision:
- The account theme (`users.theme`) wins only when it changed. Page load applies the saved value; a no-change save does not overwrite the local choice.
- If the background save from the navbar toggle fails, the local choice is kept (not reverted). The toggle reads CSRF from the meta tag and checks `res.ok`.

Why: a failed network save must not flip the visitor's theme back, and an unchanged account value must not override a theme the user just picked on this device.

Related: [[account-settings-interface]], [[dark-mode]], [[00-Index]]
