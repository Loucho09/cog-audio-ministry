# Account settings tasks
Spec: [[account-settings]] · Brief: `docs/account-settings-prompt.md` · Decisions: [[account-settings-interface]], [[account-settings-migration]], [[tagalog-strings]]

- [x] S1 migration + casts + `AccountSettings` module + tests
- [x] S2 `/settings` page + Form Request + controller + links (member menus, admin home, Filament user menu)
- [x] S3 locale middleware + `lang/tl/` + queued email locale
- [x] S4 notification prefs via `AccountSettings::wantsEmail` + navbar theme toggle saves to the account
- [x] S5 polish phone/tablet/PC, light/dark, brain notes
- [x] reviewer run + fixes 42dcb01 (reviewed b9bb746..aa891bd, no must-fix; see [[account-settings]])
- [x] brain-keeper (notes updated, decision [[theme-sync-account]])
- [ ] merge to main, after [[admin-dashboard-mix]] is merged (owner)
