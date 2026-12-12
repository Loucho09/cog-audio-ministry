# Decision: build the iPhone app on a GitHub macOS runner

Date: 2026-12-12
Status: accepted (owner approved the workflow file 2026-12-12)
Related: [[iphone-app]], [[android-app]]

## Decision
- No Mac. The iPhone app is built on GitHub Actions' macOS runner (`macos-26`). Free for this public repo.
- The Xcode project is made by XcodeGen from `ios/project.yml` on the runner. The `.xcodeproj` is not hand-written and not kept in git.
- XcodeGen is installed with Homebrew on the runner only. Nothing is added to Composer, npm or the repo.
- Signing secrets (later) go only into GitHub Actions secrets, added by the owner. Never in the repo or in chat.

## Alternatives
- Hand-written `.xcodeproj`: fragile, hard to review.
- Paid cloud Mac (for example Codemagic): costs money each month.
- Owner buys a Mac: not planned.

## Consequences
- Each build is checked on the runner, not on a local machine.
- The first proof run is the first real test. Nothing is proven until it passes.
