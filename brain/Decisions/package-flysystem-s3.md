# Package: league/flysystem-aws-s3-v3
Date: 2026-12-11
Status: added on `fix/team-and-photos` (3.35.3), committed; owner merges
Feature: [[team-and-photo-fix]]

## Why
- Laravel Cloud starts each deploy with a fresh disk, so uploaded photos are lost.
- Photos need a bucket (S3-style, public). This package lets Laravel use it as a disk.

## Command
`composer require "league/flysystem-aws-s3-v3:3.*" --with-all-dependencies`

Keep the version without a caret. On Windows the `^` was dropped and the lock file pinned 3.0.0.

## Cost
Buckets are paid by usage. Set a budget alert (see `SPENDING-LIMITS.md`).
