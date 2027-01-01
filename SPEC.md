# SPEC: Performant Duplicate Page
<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-duplicate-page` (free on WordPress.org: yes, checked 2026-12-25; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-29 |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-duplicate-page.md` |
| Prefix | `perfdup_` (hooks, options); namespace `Performant\DuplicatePage` |

## 1. One-liner

Copy a post, page or product as a draft in one click. Nothing on your front end, no notices unless your site can't run it, nothing else changed.

## 2. The problem and who has it

Editors copy a page to start a new one from it, or to rework a live page without touching it. The popular copy plugins are loved, but their lowest-rated reviews report broken permalinks, slow pages, lost pages, and notices that cannot be dismissed. A copy that harms the original costs real traffic.

| User | Job they hire it for | How they'll judge it |
| --- | --- | --- |
| Editor or site owner | Start a new page or post from an existing one | One click, and the copy is a draft that looks like the original |
| Shop manager | Copy a product to make a variation of it | The copy is a draft with no duplicate SKU |
| Agency | Reuse a page layout (builder content) | The layout comes across unchanged |

## 3. Evidence: the pains we fix

Titles of one-star reviews, first page, read 2026-12-25 (bodies not read; see §15).

| # | Pain (their words) | Source links | Our answer |
| --- | --- | --- | --- |
| P1 | "Messed up my permalinks" | [reviews](https://wordpress.org/support/plugin/duplicate-page/reviews/?filter=1) | We never flush rewrite rules or touch permalink settings |
| P2 | "Slows down my entire website"; "Duped pages extremely slow to load" | same | No front-end code, no assets, no queries on page loads |
| P3 | "Duplicate Post Draft made Original Published Post 404 Error"; "Lost pages" | [reviews](https://wordpress.org/support/plugin/duplicate-post/reviews/?filter=1) | The original is never written to; the copy is always a new draft |
| P4 | "Adds bloating undismissable notices"; "Annoying ads"; "Incessant admin notifications" | same | No notices (except the one saying the site can't run the plugin), no ads, no upsells; the only admin-bar item is a plain tool link for the post being edited (v0.3, F9), never promotion |
| P5 | "Changed Formatting and Page Settings" | first link | Content, excerpt, taxonomies, meta, template and parent are copied exactly |
| P6 | "Unable to delete plugin" | first link | Uninstall removes our options (the version and the settings, v0.3); nothing else was stored |

## 4. Competitors and our angle

Public facts from each plugin's wordpress.org page and API, read 2026-12-25.

| Plugin | Active installs | Last updated | Rating | Does well | Falls short |
| --- | --- | --- | --- | --- | --- |
| [Duplicate Page](https://wordpress.org/plugins/duplicate-page/) | 3,000,000+ | 2026-05-08 | 4.8 (469) | Duplicates posts, pages and custom post types; a settings page chooses the copy's status | Its page lists user roles, post types, link location, redirect, prefix and suffix as Pro features; reviews report permalink and speed problems (P1, P2) |
| [Yoast Duplicate Post](https://wordpress.org/plugins/duplicate-post/) | 3,000,000+ | 2026-12-07 | 4.7 (538) | Row link, bulk clone, edit-screen and admin-bar links, role and post-type settings | Reviews report notices and ads (P4) and a published original affected (P3) |
| [Duplicate Post (copy-delete-posts)](https://wordpress.org/plugins/copy-delete-posts/) | 300,000+ | 2026-12-03 | 4.9 (1,641) | Highly rated | Its free feature list was not read (§15) |

**Our angle in one sentence:** the copy plugin that only copies: always a draft, never touches the original, and shows you nothing else.

**Parity with the closest competitor's free version** (Yoast Duplicate Post, description read 2026-12-25).

| Their free version | Ours (v0.1 / later / not doing) | Where (§ or F-number) |
| --- | --- | --- |
| "Clone" link under the title in the posts list | v0.1 | F1 |
| Copy of any post type | v0.1: posts, pages and public custom post types, products included | F1, F3 |
| "New Draft" link (copy and open it) | v0.1: our one link is "Duplicate", which makes the draft and opens it in the editor | F1 |
| Bulk "Clone" in Bulk Actions | in 0.1.0 (§7) | in 0.1.0 |
| Link on the edit screen ("Copy to a new draft") | v0.1: an entry in the block editor's post menu | F2 |
| Link in the admin bar | **v0.3**: "Copy to a new draft" on a single post, page or product, for users who can edit it; a setting turns it off (DECISIONS row 136) | F9 |
| Template tag to clone from the front end | not doing: no front-end code | §6 |
| Settings for post types, the copy's status and title suffix | **v0.3**: three settings, defaults keep today's behaviour (DECISIONS row 136: plugin quality above all else) | F9, F10 |
| Settings for roles and what to copy | not doing: WordPress capabilities decide who; defaults copy everything safely (design-guidance 13) | F4 |
| Bulk "Clone" in Bulk Actions (the row above, built in v0.2) | **0.1.0** (built in v0.2): a "Duplicate" entry in Bulk Actions on every list that has the row link; every copy a draft | F7 |

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head keyword phrase (in the name) | duplicate page |
| Tags (up to 5) | duplicate page, duplicate post, clone, copy, duplicate product |
| Other phrases for the readme | clone a page, copy a post, duplicate WooCommerce product, copy page as draft |

How these were chosen: people type "duplicate page" and "duplicate post" (the two leading plugins' own names). The display name is generic and in use by others; the file and slug name stay.

## 6. Must never

Each has a test in §12.

1. Overwrite, republish, trash or otherwise write to the original post, its meta or its terms.
2. Create a copy with any status except `draft`, whatever the original's status (published, scheduled, private, pending). From v0.3 the owner may choose `pending` in the settings (F10); the default stays `draft`, and no setting allows `publish`, `future` or `private`.
3. Flush rewrite rules, or change any permalink or permalink setting.
4. Load any script, style or markup on the front end; run any code on front-end requests beyond the plugin's own file loading. The one exception (v0.3, F9): for a logged-in user who can edit the post being viewed, one admin-bar node on a single post, page or product, with no script or style of our own.
5. Add an admin notice, an ad, an upsell, a dashboard widget or an activation redirect. The one allowed notice is the requirements notice decided in #77: an error on the Plugins screen when the site's PHP or WordPress is below the minimum, so the plugin can't run. The admin-bar "Copy to a new draft" link (v0.3, F9) is a tool link, not promotion, and is allowed.
6. Copy edit locks or WooCommerce SKUs; leave a copy with the same SKU as the original.
7. Create a copy for a user who cannot edit the original or cannot create posts of that type, or for a request without a valid nonce.
8. Store any option except the version and the v0.3 settings (`perfdup_settings`, F10); make any outside request.

## 7. Scope

| Capability | In v0.1 |
| --- | --- |
| "Duplicate" row action in the posts list for every public post type that shows an admin list | yes |
| "Duplicate" entry in the block editor's post options menu | yes |
| Copy of title, content, excerpt, author set to the current user, comment and ping status, menu order, parent, template, format, taxonomy terms and post meta | yes |
| New unique slug; title suffix " (Copy)" | yes |
| Copy status always draft | yes |
| WooCommerce product copy (SKU blanked) | yes |
| Settings page (Settings → Duplicate Page): copy status, title suffix, post types, admin-bar link | v0.3 (F10) |
| Admin-bar "Copy to a new draft" on a single post, page or product | v0.3 (F9) |
| Bulk "Duplicate" in the posts list's Bulk Actions menu | yes, shipped in 0.1.0 (built in v0.2) |
| WP-CLI `wp perfdup duplicate <id>...` | yes, shipped in 0.1.0 (built in v0.2) |

**Shipped status:** the first release is 0.1.0 and includes the two v0.2 rows above (bulk duplicate and WP-CLI), as decided in #78 (factory#1208); `readme.txt` describes both. Nothing else in this table changes.

**Not doing (v1), and why:** bulk duplicate and a rewrite-and-replace workflow (not needed for the basic job); copying between sites on multisite; copying comments; copying attachments' files (the copy points to the same media); and a front-end tag (see §4). The settings page and admin-bar link are v0.3 (§7 table, DECISIONS row 136).

**v0.2 scope note:** v0.2 builds the two items marked later above: bulk duplicate and WP-CLI. Where the v0.1 "Not doing (v1)" list names bulk duplicate, v0.2 supersedes it; the rest of that list still stands (rewrite-and-replace, multisite copy, comments, media files, front-end tag). v0.2 adds no stored data, no outside request and no dependency.

## 8. User flows and acceptance criteria

1. **F1 Duplicate from the list:** open Posts, Pages or Products → hover a row → click "Duplicate" → land in the editor on the new draft.
   - [ ] Given a published page, when an editor clicks Duplicate, then a new post of the same type exists with status `draft`, the title "<original title> (Copy)", and the editor opens on it.
   - [ ] Given the same click, then the original's status, content, slug and modified date are unchanged.
   - [ ] Given a scheduled or private original, when duplicated, then the copy is `draft` with no scheduled date.
   - [ ] Given a user who cannot edit that post, then no Duplicate link shows, and a hand-built URL returns a "not allowed" error and creates nothing.
   - [ ] Given a link with a missing or wrong nonce, then nothing is created.
2. **F2 Duplicate from the editor:** open a post in the block editor → open the post options menu → choose "Duplicate" → land on the new draft.
   - [ ] Given an open post, when the entry is chosen, then the same result as F1 occurs; unsaved changes in the editor are not part of the copy (the saved post is copied).
   - [ ] Given the classic editor, then no entry shows and F1 remains available.
3. **F3 What is copied:**
   - [ ] Given taxonomy terms (categories, tags, custom taxonomies), then the copy has the same terms.
   - [ ] Given meta with serialized arrays, JSON strings with backslashes, or builder data (Elementor), then the copy's values equal the original's after `get_post_meta` on both.
   - [ ] Given `_edit_lock`, `_edit_last` and `_wp_old_slug`, then none is copied.
   - [ ] Given a page with a parent and a menu order, then the copy keeps both.
   - [ ] Given a slug already used by another post, then the copy gets a unique slug (`-2` style, via `wp_unique_post_slug`).
   - [ ] Given a featured image, then the copy uses the same attachment; no file is duplicated.
4. **F4 Products:**
   - [ ] Given a WooCommerce product with SKU `ABC`, then the copy's SKU is empty and the original keeps `ABC`.
   - [ ] Given a variable product, then the copy has no variations linked to the original's, and the status of the copy is draft (see §15 item 1).
5. **F5 Who may duplicate:**
   - [ ] Given an author, then Duplicate shows on their own posts and not others'; given an administrator, on all.
   - [ ] Given a post type the user cannot create (`create_posts` capability of that type), then no link shows.
   - [ ] Given a post type that is not public or has no admin list, then no link shows.
6. **F6 Doing nothing else:**
   - [ ] Given the plugin is active, then a front-end page load makes 0 extra queries and loads 0 bytes of our assets.
   - [ ] Given any duplicate, then `flush_rewrite_rules` is not called and no admin notice is added.
   - [ ] Given a failed copy (database error), then the user sees WordPress's standard error screen and no half-made draft remains.
7. **F7 (v0.2) Bulk duplicate:** open Posts, Pages or Products → tick rows → choose "Duplicate" in Bulk Actions → Apply → land back on the list, showing drafts.
   - [ ] Given three ticked published posts, when Apply is chosen, then three new drafts exist, each titled "<original title> (Copy)", each with the same copy rules as F1 and F3, and the originals are unchanged.
   - [ ] Given a selection that includes a post the user cannot edit, then that post is skipped and creates nothing; the others are copied.
   - [ ] Given a user who cannot create posts of that type, then the "Duplicate" entry is not in Bulk Actions, and a hand-built request creates nothing.
   - [ ] Given a request without a valid bulk-action nonce, then nothing is created.
   - [ ] Given an empty selection, then nothing is created and the page returns to the list with no message (no notices, §6.5).
   - [ ] Given a trashed post in the selection, then it is skipped.
   - [ ] Given a database error part-way, then the user sees WordPress's standard error screen, no half-made draft remains for the post that failed, and drafts already made stay as ordinary drafts.
   - [ ] Given any bulk run, then the redirect goes to the same list filtered to drafts, via `wp_safe_redirect`; no admin notice is added and `flush_rewrite_rules` is not called.
8. **F8 (v0.2) WP-CLI:** run `wp perfdup duplicate <id>... --user=<id|login>` → one line per copy with the new id.
   - [ ] Given valid ids and a user who may edit them, then each copy is a draft by the same rules as F1 and F3, and the command prints the new ids, one per line (`--porcelain` prints only the ids).
   - [ ] Given no `--user` (WP-CLI runs as user 0), then the command stops with an error "A user is required" and creates nothing.
   - [ ] Given an id that does not exist, is trashed or is not editable by that user, then the command prints a warning for it, creates nothing for it, goes on with the rest and exits non-zero.
   - [ ] Given no ids, then the command prints its usage and creates nothing.
   - [ ] Given any run, then the original is untouched and the copy is a draft whatever the original's status.
9. **F9 (v0.3) Admin-bar link:** view or edit a single post, page or product while logged in → click "Copy to a new draft" in the admin bar → land in the editor on the new draft.
   - [ ] Given a user who can edit the post and the setting on (the default), then the node shows on the front end and on the edit screen, and the click makes the same copy as F1.
   - [ ] Given a user who cannot edit the post, a post type outside the chosen types, an archive, the setting off, or a logged-out visitor, then no node shows.
   - [ ] Given the node, then it loads no script or style of ours and adds no query for a logged-out visitor; the nonce and capability rules of F1 apply.
10. **F10 (v0.3) Settings:** open Settings → Duplicate Page (users with `manage_options`) → change the copy's status, title suffix, post types or admin-bar link → save.
   - [ ] Given defaults, then copies are `draft`, titled "<title> (Copy)", for all editable types, with the admin-bar link on: exactly today's behaviour.
   - [ ] Given status `pending`, then every copy (list, editor, bulk, admin bar, WP-CLI) is `pending`; any other stored value falls back to `draft`, and no copy is ever `publish`, `future` or `private`.
   - [ ] Given an empty suffix, then the copy has the original's title; given a suffix, then it is used (escaped on output, up to 40 characters, plain text).
   - [ ] Given a restricted list of post types, then the row link, bulk entry, editor entry and admin-bar link show only for those types, and a hand-built request for another type creates nothing.
   - [ ] Given the plugin is uninstalled, then `perfdup_settings` is deleted.
   - [ ] Given a request without `manage_options` or a valid nonce, then nothing is saved.

## 9. Design

- **Components** (one job each):
  1. `Plugin`: loads the others and checks versions; no dependency.
  2. `RowAction`: adds the "Duplicate" link to `post_row_actions` and `page_row_actions`; depends on `Permissions`.
  3. `EditorMenu`: registers the block-editor menu entry (a small script on the post editor screen only); depends on `Handler`'s URL.
  4. `Handler`: the `admin-post.php` action that checks the nonce and capabilities, then calls `Copier` and redirects; depends on `Permissions`, `Copier`.
  5. `Permissions`: whether the current user may copy a given post.
  6. `Copier`: creates the draft with `wp_insert_post`, then calls `MetaCopier` and `TermCopier`.
  7. `MetaCopier`: copies meta with the skip list and the filter `perfdup_skip_meta_keys`.
  8. `TermCopier`: copies terms for every taxonomy of the post type.
  9. `ProductRules`: blanks the SKU for WooCommerce products; runs only when WooCommerce is active.
  10. `Uninstall`: deletes the version option and the settings option.
  11. **(v0.2)** `BulkAction`: adds "Duplicate" to the `bulk_actions-edit-{type}` filter of every type that shows the row link and handles `handle_bulk_actions-edit-{type}`: checks the bulk nonce, asks `Permissions` per post, calls `Copier` for each allowed post, redirects to the list filtered to drafts; depends on `Permissions`, `Copier`.
  12. **(v0.2)** `CliCommand`: the `wp perfdup duplicate` command, registered only when `WP_CLI` is defined; refuses to run without a current user; asks `Permissions` per id, calls `Copier`; depends on `Permissions`, `Copier`.
  13. **(v0.3)** `Settings`: reads the one settings array (`perfdup_settings`, autoloaded) and registers the screen under Settings → Duplicate Page with the Settings API; capability `manage_options`; every value is sanitised against a fixed list. `Copier`, `RowAction`, `BulkAction` and `EditorMenu` read it through `Settings`.
  14. **(v0.3)** `AdminBar`: adds the "Copy to a new draft" node on a single post, page or product (front end and edit screen) when the setting is on and `Permissions` allows; depends on `Settings`, `Permissions`, `Handler`'s URL.
- **Data:**

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Plugin version (`perfdup_version`) | `wp_options`, autoload no | current version | yes |
| (v0.3) Settings (`perfdup_settings`): `status` (`draft` or `pending`), `suffix` (text, up to 40 characters, may be empty), `post_types` (list of editable types), `admin_bar` (on or off) | `wp_options`, one array, autoload yes; written only when the owner first saves Settings (§14) (read on every admin request and on front-end requests of logged-in users only for the admin bar, so it must cost no extra query) | `draft`; ` (Copy)`; all editable types; on | yes |

- **Hooks and REST:** one `admin-post.php` action (`perfdup_duplicate`, GET, nonce `perfdup_duplicate_<id>`, capability per `Permissions`); no REST routes. Filters for developers: `perfdup_skip_meta_keys` (array of keys not copied), `perfdup_copy_title` (the new title), `perfdup_post_copied` (action: new id, original id).
- **Admin UI:** v0.1 to v0.2: no screen of its own, the row link only. v0.3 adds the Settings → Duplicate Page screen (F10) and the admin-bar link (F9). The editor entry loads its script only on the post editor screen. No empty, loading or settings states.
- **(v0.2) Hooks:** bulk and WP-CLI copies run through `Copier`, so the same filters and action fire for each copy; no new hooks.
- **(v0.2) Admin UI and states:** The bulk entry sits in the existing Bulk Actions menu, with no screen, script or style of its own. Its states: no rows ticked → WordPress's own behaviour, we add nothing; error → WordPress's standard error screen; no permission → the entry is absent. WP-CLI states: no ids → usage; no user → error; per-id failure → warning and non-zero exit.
- **Component → flows map:**

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/RowAction.php` | F1, F5 | administrator, editor, author |
| `src/EditorMenu.php`, `assets/editor.js` | F2 | editor |
| `src/Handler.php` | F1, F2, F5, F6 | administrator, editor, author |
| `src/Permissions.php` | F5 | administrator, author |
| `src/Copier.php` | F1, F3, F6 | editor |
| `src/MetaCopier.php` | F3 | editor |
| `src/TermCopier.php` | F3 | editor |
| `src/ProductRules.php` | F4 | shop_manager |
| `src/Plugin.php`, `src/Uninstall.php` | F6 | administrator |
| `src/BulkAction.php` (v0.2) | F7, F5 | administrator, editor, author |
| `src/CliCommand.php` (v0.2) | F8 | administrator (a WP-CLI user) |
| `src/Settings.php` (v0.3) | F10 | administrator |
| `src/AdminBar.php` (v0.3) | F9 | administrator, editor, author |
| `src/Requirements.php` | none (the requirements notice, #77) | every user who can see the Plugins screen |
| `src/Autoloader.php` | none (loads the classes above) | none |

- **(v0.3) Decisions written in:** the stored `post_types` list is left out when every editable type is ticked, so "all" includes types registered later (#102); the suffix is trimmed, and the title joins it with one space (#102); `Permissions::can_duplicate()` is the one post-type check, and WP-CLI follows it with the reason "its post type is not enabled in Settings → Duplicate Page" (#104); the admin-bar node is top level, after "Edit", and hooks only `admin_bar_menu` (#105).

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page (active vs inactive) | +0 queries, 0 bytes of our code or assets (PR gate); time recorded, judged nightly | QUALITY.md §5 |
| The duplicate request | A post with 100 meta rows and 5 terms: no more than 45 reads (41 measured, mostly WordPress's own: `wp_insert_post`, the slug checks, the term API). A write is an `INSERT`, `UPDATE` or `DELETE` on `postmeta`, `terms`, `term_taxonomy` or `term_relationships`; writes scale with the post's meta and terms and are reported, not budgeted. Every other query is a read; 500 ms on the large fixture, recorded nightly | a test on that request, counting queries |
| Our admin screen | the posts list adds 0 queries per row beyond one capability check | a query-count test on a 50-row list |
| Background work | none | none |
| (v0.2) The posts list with the bulk entry | 0 extra queries per row; one capability check per post type for the menu | a query-count test on a 50-row list |
| (v0.2) A bulk request of 20 posts | per post, the same budget as the duplicate request; no queries beyond that for the batch except one capability check per post | a test counting queries for 20 posts |
| (v0.3) Settings | one autoloaded option, no extra query on any request; the admin-bar node adds 0 queries beyond `Permissions` for a user already logged in, and nothing for a visitor | a query-count test on a front-end request, logged in and out |
| (v0.2) A WP-CLI run | per id, the same as the duplicate request; runs only in WP-CLI, never on a page load | the same test, through the command |

## 11. Compatibility

- Versions: WordPress 6.8, PHP 8.0 and the matrix in `research/PRODUCTION_PROFILE.md`.
- Runs alongside: Elementor and other builders (their meta is copied as stored); WooCommerce. The conflict set is **WooCommerce 11.4.1** and **Elementor 4.4.4** (the versions wordpress.org served on 2026-12-28); the rest of it comes from research/PRODUCTION_PROFILE.md (factory), not yet copied. `tests/e2e/conflict.spec.ts` runs F1 from the Pages and Products lists with both active, in the nightly suite.
- Multisite: works per site; network-activated is fine; no cross-site copy.
- Block editor: supported (F2). Classic editor: row link only. Shortcodes and widgets: not applicable.
- WooCommerce products: HPOS does not affect products (they are posts); SKU rule in F4. Block checkout: not touched.
- Page builders that store layout outside post meta (their own tables) are not copied. The readme says so. No page builder has been tested by name yet (§15 item 2 stays open), so the readme names none.

## 12. Tests that prove it

| Pain # / flow # | Test (type, file) | Passes when |
| --- | --- | --- |
| P1, F6 | PHPUnit `FlushTest` | `flush_rewrite_rules` is never called and the rewrite option is unchanged after a copy |
| P2, F6 | PHPUnit `FrontEndTest`; budget job | 0 extra queries and 0 enqueued assets on a front-end request |
| P3, F1 | PHPUnit `OriginalUntouchedTest` | original's row and meta are identical before and after, for published, scheduled and private originals |
| P4, §6.5 | PHPUnit `NoticesTest`; Playwright smoke | no `admin_notices` callback registered by us when requirements are met; when unmet, only the Plugins-screen error; activation causes no redirect |
| P5, F3 | PHPUnit `MetaCopyTest` | serialized, JSON-with-backslash and large values are equal after copy; skip list honoured |
| P6, §14 | PHPUnit `UninstallTest` | leftover scan finds nothing after uninstall |
| F1, F5 | PHPUnit `HandlerTest` | no nonce, wrong nonce, no capability and wrong type each create nothing |
| F1, F2 | Playwright `duplicate.spec.ts` | list link and editor menu entry each land on a draft |
| F4 | PHPUnit `ProductTest` (WooCommerce) | SKU blank on copy, kept on original |
| F7 (v0.2) | PHPUnit `BulkActionTest` | three ticked posts make three drafts; unauthorised posts are skipped; no nonce, wrong nonce, no capability and empty selection each create nothing; redirect is to the draft-filtered list |
| F7, F5 (v0.2) | PHPUnit `BulkMenuTest` | the entry is present only for types the user can create; the list adds 0 queries per row |
| F7, P3 (v0.2) | PHPUnit `OriginalUntouchedTest` (extended) | originals are identical before and after a bulk run |
| F7, F1 (v0.2) | Playwright `bulk-duplicate.spec.ts` | tick two rows, apply, see two drafts in the list |
| F10 (v0.3) | PHPUnit `SettingsTest` | defaults equal today's behaviour; bad status, suffix and types are sanitised; `publish`, `future` and `private` are never accepted; saving needs `manage_options` and a nonce |
| F10, §6.2 (v0.3) | PHPUnit `CopyStatusTest` | with `pending` set, copies from list, bulk, editor, admin bar and WP-CLI are `pending`, from published, scheduled and private originals alike |
| F10 (v0.3) | PHPUnit `PostTypesSettingTest` | links show only for chosen types; a forged request for another type creates nothing |
| F9, §6.4 (v0.3) | PHPUnit `AdminBarTest` | the node shows only for a user who can edit a single post of a chosen type with the setting on; none on archives, for visitors or with the setting off; `FrontEndTest` still shows 0 queries and 0 assets for visitors |
| F9, F10 (v0.3) | Playwright `settings.spec.ts` | change the suffix and status, save, duplicate from the admin bar, see the new title and status |
| §14 (v0.3) | PHPUnit `UninstallTest` (extended) | leftover scan finds neither `perfdup_version` nor `perfdup_settings` |
| §14, §10 (v0.3) | PHPUnit `SettingsTest` | a request with nothing saved runs no query for the settings; saving writes `perfdup_settings`, autoloaded, and a later save overwrites it |
| F8 (v0.2) | PHPUnit `CliCommandTest` | drafts made with `--user`; no user, bad id and trashed id each create nothing and exit non-zero; `--porcelain` prints only ids |

Edge cases to test: a post with 5,000 meta rows; an empty post; a title with quotes and emoji; a hierarchical page tree (child copied alone keeps its parent); a post whose type has no taxonomies; a custom post type that supports no editor; a trashed original (no link); multisite subsite; two copies in a row (slugs `-2`, `-3`).

**(v0.2) Edge cases:** a bulk run of 100 posts; the same id listed twice in the CLI (two copies, slugs `-2`, `-3`); a bulk selection that mixes types in a list of one type (not possible, skipped if forged); a selection of only unauthorised posts (nothing created, back to the list); a bulk run of posts with 5,000 meta rows each.

## 13. Privacy, security and outside connections

- External requests: none.
- Personal data: the copy's author is the current user (a post author field, nothing new stored). Nothing for the exporter or eraser to add.
- Capability: the user must pass `edit_post` on the original and `create_posts` for the type (`current_user_can( get_post_type_object(...)->cap->create_posts )`). Password-protected and private originals need the same `edit_post` check; their password is copied only if the user may edit it. Nonce per post id. Redirect only to the editor URL of the new post, with `wp_safe_redirect`. Titles escaped on output; copied content is written with the same capability filtering as `wp_insert_post` (a user without `unfiltered_html` gets filtered content, via `wp_slash` and the standard KSES filters).

## 14. Install, upgrade, deactivate, uninstall

Install stores `perfdup_version` on activation (every site when network-activated), as before. From v0.3, `perfdup_settings` is written only when the owner first saves Settings, autoloaded; nothing writes the defaults, and a missing option means the defaults. Reads come from the autoloaded set WordPress has already loaded (`wp_load_alloptions()`), so a missing option costs no query either (§10), on every site, upgraded sites and new subsites included. Saving later overwrites the option. Upgrade: no stored data to migrate; the version option is updated when the Plugins screen next loads (not on every admin request: the option is not autoloaded, so reading it would add a query to every admin screen). Deactivate changes nothing and loses nothing. Uninstall deletes `perfdup_version` and `perfdup_settings`; copies the plugin made are ordinary posts and stay.

## 15. Open questions

1. Variable products: the research did not test how variations should copy (new variation posts, or none). The developer tests in WooCommerce and records the result; if variations cannot be copied safely, the copy has no variations and the readme says so. Resolved: the copy has no variations; tested in `ProductTest` (`test_variable_product_copy_has_no_variations`: the copy of a variable product with two variations has none, and the original keeps both and its SKU), with WooCommerce 11.4.1 active, in the dev stack on 2026-12-29 and in the `woocommerce` dev-check job (#28).
2. Which page builders keep layouts outside post meta, and so are not copied by meta copy. The developer tests Elementor and the block editor, and lists what was tested. Resolved by the developer.
3. Whether the permalink claim (P1) reproduces on the leaders: not tested; our test only proves we never flush.
4. The competitors' one-star review bodies and the free feature list of the third competitor were not read.
5. (v0.2) Whether a bulk run of a very large selection (the list's per-page can be raised) risks a PHP time limit. The developer measures 100 posts on the large fixture and records the result; if it fails, the fix (stop after a fixed count, or copy in the order ticked and say so in the readme) is decided in that issue, not here. Measured: 100 posts (100 meta rows, 5 terms each) in 0.92 s in the dev container (`BulkBudgetTest`, #58), under the 15 s threshold, so no limit was added. One copy, recorded by `CopierBudgetTest` (#76) in the dev container on 2026-12-28 (single site / multisite): 100 meta rows and 5 terms, 0.03 s / 0.03 s, under the 500 ms SPEC §10 budget; 5,000 meta rows (§12 edge case), 0.75 s / 0.75 s, which is over 500 ms but has no budget of its own (§10 budgets the large fixture only).
6. (v0.2) Whether WP-CLI should accept `--user` only, or also fall back to a documented default user. v0.2 requires `--user` so §6.7 holds; revisit only if users ask.

## 16. Sources

- Installs, ratings, dates, descriptions: https://api.wordpress.org/plugins/info/1.2/ (searches and plugin information for `duplicate-page` and `duplicate-post`), 2026-12-25.
- Reviews (titles): https://wordpress.org/support/plugin/duplicate-page/reviews/?filter=1 and https://wordpress.org/support/plugin/duplicate-post/reviews/?filter=1, 2026-12-25.
- https://developer.wordpress.org/reference/hooks/post_row_actions/, 2026-12-25.
