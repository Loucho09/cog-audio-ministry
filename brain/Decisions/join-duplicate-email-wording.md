# Join form duplicate email: keep the neutral message
Date: 2026-12-02 · Status: NEEDS OWNER CONFIRMATION
Related: [[simple-ux-join-login]], [[join-application-rules]], [[simple-ux-gaps]]

## Decision
- The brief asked for "This email already has an account. Log in or reset your password".
- The join form keeps its current message ("We can't take a new request with this email. If you already asked to join or have an account, please wait for our reply or try logging in.").

## Why
- The join form is public. Saying "already has an account" lets anyone check which emails belong to members (account enumeration). The current text gives the same next step without revealing that.
- If the owner still wants the exact brief text, it is a one-line change in `lang/en/join.php`.
