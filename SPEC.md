# SPEC: Performant Duplicate Page
<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-duplicate-page` (free on WordPress.org: yes, checked 2026-12-25; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-25 |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-duplicate-page.md` |
| Prefix | `perfdup_` (hooks, options); namespace `Performant\DuplicatePage` |

## 1. One-liner

Copy a post, page or product as a draft in one click. It loads nothing on your site's front end, shows no notices and changes nothing else.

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
| P4 | "Adds bloating undismissable notices"; "Annoying ads"; "Incessant admin notifications" | same | No notices, no ads, no admin-bar items |
| P5 | "Changed Formatting and Page Settings" | first link | Content, excerpt, taxonomies, meta, template and parent are copied exactly |
| P6 | "Unable to delete plugin" | first link | Uninstall removes our one option; nothing else was stored |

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
| Bulk "Clone" in Bulk Actions | later (§7) | not in v0.1 |
| Link on the edit screen ("Copy to a new draft") | v0.1: an entry in the block editor's post menu | F2 |
| Link in the admin bar | not doing: no admin-bar items (design-guidance 6) | §6 |
| Template tag to clone from the front end | not doing: no front-end code | §6 |
| Settings for roles, post types and what to copy | not doing: WordPress capabilities decide who; defaults copy everything safely (design-guidance 13) | F4 |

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
2. Create a copy with any status except `draft`, whatever the original's status (published, scheduled, private, pending).
3. Flush rewrite rules, or change any permalink or permalink setting.
4. Load any script, style or markup on the front end; run any code on front-end requests beyond the plugin's own file loading.
5. Add an admin notice, an ad, an upsell, an admin-bar item, a dashboard widget or an activation redirect.
6. Copy edit locks or WooCommerce SKUs; leave a copy with the same SKU as the original.
7. Create a copy for a user who cannot edit the original or cannot create posts of that type, or for a request without a valid nonce.
8. Store any option except a version; make any outside request.

## 7. Scope

| Capability | In v0.1 |
| --- | --- |
| "Duplicate" row action in the posts list for every public post type that shows an admin list | yes |
| "Duplicate" entry in the block editor's post options menu | yes |
| Copy of title, content, excerpt, author set to the current user, comment and ping status, menu order, parent, template, format, taxonomy terms and post meta | yes |
| New unique slug; title suffix " (Copy)" | yes |
| Copy status always draft | yes |
| WooCommerce product copy (SKU blanked) | yes |
| Settings page | no |
| WP-CLI `wp perfdup duplicate <id>` | no, later |

**Not doing (v1), and why:** bulk duplicate and a rewrite-and-replace workflow (not needed for the basic job); copying between sites on multisite; copying comments; copying attachments' files (the copy points to the same media); a settings page, admin-bar link and front-end tag (see §4).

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
  10. `Uninstall`: deletes the version option.
- **Data:**

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Plugin version (`perfdup_version`) | `wp_options`, autoload no | current version | yes |

- **Hooks and REST:** one `admin-post.php` action (`perfdup_duplicate`, GET, nonce `perfdup_duplicate_<id>`, capability per `Permissions`); no REST routes. Filters for developers: `perfdup_skip_meta_keys` (array of keys not copied), `perfdup_copy_title` (the new title), `perfdup_post_copied` (action: new id, original id).
- **Admin UI:** no screen of its own. The row link only. The editor entry loads its script only on the post editor screen. No empty, loading or settings states.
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

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page (active vs inactive) | +0 queries, 0 bytes of our code or assets (PR gate); time recorded, judged nightly | QUALITY.md §5 |
| The duplicate request | A post with 100 meta rows and 5 terms: no more than 20 queries beyond the meta and term writes themselves; 500 ms on the large fixture, recorded nightly | a test on that request, counting queries |
| Our admin screen | the posts list adds 0 queries per row beyond one capability check | a query-count test on a 50-row list |
| Background work | none | none |

## 11. Compatibility

- Versions: WordPress 6.8, PHP 8.0 and the matrix in `research/PRODUCTION_PROFILE.md`.
- Runs alongside: the conflict set; Elementor and other builders (their meta is copied as stored); WooCommerce.
- Multisite: works per site; network-activated is fine; no cross-site copy.
- Block editor: supported (F2). Classic editor: row link only. Shortcodes and widgets: not applicable.
- WooCommerce products: HPOS does not affect products (they are posts); SKU rule in F4. Block checkout: not touched.
- Page builders that store layout outside post meta (their own tables) are not copied; v0.1 lists what was tested in the readme (§15 item 2).

## 12. Tests that prove it

| Pain # / flow # | Test (type, file) | Passes when |
| --- | --- | --- |
| P1, F6 | PHPUnit `FlushTest` | `flush_rewrite_rules` is never called and the rewrite option is unchanged after a copy |
| P2, F6 | PHPUnit `FrontEndTest`; budget job | 0 extra queries and 0 enqueued assets on a front-end request |
| P3, F1 | PHPUnit `OriginalUntouchedTest` | original's row and meta are identical before and after, for published, scheduled and private originals |
| P4, §6.5 | PHPUnit `NoticesTest`; Playwright smoke | no `admin_notices` callback registered by us; activation causes no redirect |
| P5, F3 | PHPUnit `MetaCopyTest` | serialized, JSON-with-backslash and large values are equal after copy; skip list honoured |
| P6, §14 | PHPUnit `UninstallTest` | leftover scan finds nothing after uninstall |
| F1, F5 | PHPUnit `HandlerTest` | no nonce, wrong nonce, no capability and wrong type each create nothing |
| F1, F2 | Playwright `duplicate.spec.ts` | list link and editor menu entry each land on a draft |
| F4 | PHPUnit `ProductTest` (WooCommerce) | SKU blank on copy, kept on original |

Edge cases to test: a post with 5,000 meta rows; an empty post; a title with quotes and emoji; a hierarchical page tree (child copied alone keeps its parent); a post whose type has no taxonomies; a custom post type that supports no editor; a trashed original (no link); multisite subsite; two copies in a row (slugs `-2`, `-3`).

## 13. Privacy, security and outside connections

- External requests: none.
- Personal data: the copy's author is the current user (a post author field, nothing new stored). Nothing for the exporter or eraser to add.
- Capability: the user must pass `edit_post` on the original and `create_posts` for the type (`current_user_can( get_post_type_object(...)->cap->create_posts )`). Password-protected and private originals need the same `edit_post` check; their password is copied only if the user may edit it. Nonce per post id. Redirect only to the editor URL of the new post, with `wp_safe_redirect`. Titles escaped on output; copied content is written with the same capability filtering as `wp_insert_post` (a user without `unfiltered_html` gets filtered content, via `wp_slash` and the standard KSES filters).

## 14. Install, upgrade, deactivate, uninstall

Install stores `perfdup_version`. Upgrade: no stored data to migrate; the version option is updated when the Plugins screen next loads (not on every admin request: the option is not autoloaded, so reading it would add a query to every admin screen). Deactivate changes nothing and loses nothing. Uninstall deletes `perfdup_version`; copies the plugin made are ordinary posts and stay.

## 15. Open questions

1. Variable products: the research did not test how variations should copy (new variation posts, or none). The developer tests in WooCommerce and records the result; if variations cannot be copied safely, the copy has no variations and the readme says so. Resolved by the developer.
2. Which page builders keep layouts outside post meta, and so are not copied by meta copy. The developer tests Elementor and the block editor, and lists what was tested. Resolved by the developer.
3. Whether the permalink claim (P1) reproduces on the leaders: not tested; our test only proves we never flush.
4. The competitors' one-star review bodies and the free feature list of the third competitor were not read.

## 16. Sources

- Installs, ratings, dates, descriptions: https://api.wordpress.org/plugins/info/1.2/ (searches and plugin information for `duplicate-page` and `duplicate-post`), 2026-12-25.
- Reviews (titles): https://wordpress.org/support/plugin/duplicate-page/reviews/?filter=1 and https://wordpress.org/support/plugin/duplicate-post/reviews/?filter=1, 2026-12-25.
- https://developer.wordpress.org/reference/hooks/post_row_actions/, 2026-12-25.
