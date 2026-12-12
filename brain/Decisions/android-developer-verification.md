# Android developer verification: free limited distribution
Date: 2026-12-12. Owner decision. Related: [[android-app]], [[android-app-decisions]], [[phone-push-decisions]]

## Decision
Use the free Google "limited distribution" account for now.

## Why
- Free. Up to 50 phones; each phone approves the app by QR code or link.
- Needs a Google account with 2-Step Verification, a payments profile and a contact email. No ID.
- Global enforcement starts January 2027. No date announced for the Philippines yet.

## Later
- Upgrade to full distribution when more than 50 phones are needed (about 150 members).
- One-way change. $25 once; an individual needs a government ID and proof of address.

## Owner steps
1. Sign up for the limited distribution account (owner does this).
2. Register package `online.cogaudioministry.app` with the existing signing key.
