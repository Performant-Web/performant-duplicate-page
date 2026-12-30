# Roadmap

**Now, first: v0.1** (the free scope in SPEC §7, and every **v0.1** row of the parity table in SPEC §4). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order:** Milestone 1: `Lifecycle` and the lab (§12). Then the components of §9 in their listed order, each with the tests for the features it serves (§8): the logic before the screen that shows it. The admin screen, REST and WP-CLI follow the components they call. Copy diagnostics, the privacy tools, uninstall and the multisite suite come last. Anything in §6 Must never is tested in the same PR as the component it constrains.

**Then: v0.2** (the **v0.2** rows of SPEC §4 and §7 and features F7 and F8 in §8: bulk duplicate and WP-CLI). v0.2 issues do not wait for a v0.1 release.

**v0.2 build order:** after the v0.1 milestones, `BulkAction` (F7) with `BulkActionTest`, `BulkMenuTest`, the extended `OriginalUntouchedTest` and `bulk-duplicate.spec.ts`; then `CliCommand` (F8) with `CliCommandTest`. Both reuse `Permissions` and `Copier` and change neither. The v0.1 Must never tests (SPEC §6) are extended in the same PR as each component. SPEC §15 items 5 and 6 are resolved inside those issues.

**v0.3** (DECISIONS row 136): the settings page (copy status, title suffix, post types, admin-bar link) and the admin-bar "Copy to a new draft" link (SPEC §4, §7, F9, F10). The first release (0.1.0) is not held up. Build order: `Settings` with `SettingsTest` (it also writes the defaults on activation and in the `load-plugins.php` check, SPEC §14; issue #101), then `Copier` reads status and suffix (`CopyStatusTest`), then the post-type filter in `RowAction`, `BulkAction` and `EditorMenu` (`PostTypesSettingTest`), then `AdminBar` (`AdminBarTest`), then `settings.spec.ts`, the extended `UninstallTest`, and SPEC and readme updates. The planner files the build issues once this SPEC change merges.

**Next:** feedback from the first users, then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).
