=== Performant Duplicate Page ===
Contributors: performantweb
Tags: duplicate page, duplicate post, clone, copy, duplicate product
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Copy a post, page or product as a draft in one click. Nothing on your front end, no notices unless your site can't run it, nothing else changed.

== Description ==

Copy a post, page or product as a draft. The original is never changed.

* "Duplicate" link under each row of the Posts, Pages and custom post type lists, for the posts you may copy. It makes the draft and opens it in the editor.
* "Duplicate" in the block editor's options menu. It copies the saved post; unsaved edits are not copied.
* "Duplicate" in Bulk Actions on those lists. Each ticked post you may copy becomes a draft, and you land on the list of drafts. Posts you may not copy are skipped without a message.
* Copy from the command line: `wp perfdup duplicate <id>... --user=<id|login>`.
* "Copy to a new draft" in the admin bar, on a single post, page or product you are viewing or editing, for users who can edit it. Turn it off in Settings → Duplicate Page.

You may copy a post when you can edit it and can create posts of its type.

Settings → Duplicate Page sets the copy's status (Draft or Pending review), its title suffix, which post types show the copy links, and whether the admin-bar link shows. The defaults keep the plugin working exactly as before: copies are drafts titled with " (Copy)", every post type you can edit has the links, and the admin-bar link is on.

== Frequently Asked Questions ==

= What does a copy contain? =

The title with the suffix added (" (Copy)" by default), the content, excerpt, password, comment and ping settings, menu order, parent page, page template, post format, every taxonomy term (categories, tags and custom taxonomies) and all post meta, including builder data stored as post meta. The copy's author is you. Its slug is made unique, for example `my-page-2`. A featured image is the same media file, not a new copy of it.

= Can a copy be published straight away? =

No. A copy is a draft, or pending review if you choose that in Settings → Duplicate Page. It is never published, scheduled or private, whatever the original's status.

= What is not copied? =

Comments, edit locks, the slug and date history used for redirects, the media files themselves (the copy points to the same attachments), and product variations. A copied WooCommerce product has an empty SKU; the original keeps its SKU. Layouts that a page builder stores in its own database tables, rather than in post meta, are not copied.

= Does it add settings, notices or front-end code? =

It adds one settings screen, Settings → Duplicate Page, and one admin-bar link, "Copy to a new draft", for users who can edit the post. Nothing is added for visitors, and no script or style of ours loads on the front end. There are no notices, except this one: if your WordPress or PHP version is below the minimum, the Plugins screen shows a notice saying so.

= How do I remove the Copy to a new draft link? =

Turn off "Show "Copy to a new draft" in the admin bar" in Settings → Duplicate Page. The row, bulk and block editor links are separate; the post types setting on the same screen controls them.

= What does uninstall remove? =

Deleting the plugin removes its two options, `perfdup_version` and `perfdup_settings`, on every site of a network. The copies you made are ordinary posts and stay.

= Can I copy from WP-CLI? =

Yes. Run `wp perfdup duplicate <id>... --user=<id|login>`. The `--user` flag is required: without it the command stops with "A user is required" and copies nothing. Each copy is a draft, made by the same rules as the row link, so it follows the copy status, title suffix and post types settings. The command prints one line per copy with its new id. With `--porcelain` it prints only the new ids, one per line.

If an id cannot be copied, for example because it does not exist, is in the trash, or its post type is not enabled in Settings → Duplicate Page, the command prints a warning for that id and exits with a non-zero status. The other ids are still copied.

= Who can duplicate a post? =

Anyone who can edit the original post and can create posts of its type. Other users do not see the link, and a direct request from them is refused.

= Does duplicating change the original or my permalinks? =

No. The original, its meta and its terms are only read. Nothing is published, no rewrite rules are flushed and no permalink or permalink setting changes.

= What does the WooCommerce copy include? =

A draft product with the original's data and an empty SKU. Variations are not copied, so the copy has none. The original keeps its SKU and variations.

= Which page builders were tested? =

The block editor, and Elementor's stored layout (`_elementor_data`), which is copied exactly as stored; that is covered by an automated test. It was not tested with Elementor itself running. Builders that keep layouts in their own tables are not copied.

= What do the error messages mean? =

* "Sorry, you are not allowed to duplicate this item." You cannot edit the original, or cannot create posts of its type.
* "That item no longer exists." The post was deleted, or the id in the link is wrong.
* "The link you followed has expired." WordPress's own message: the link's security check failed or is old. Go back to the list, reload it and click Duplicate again.
* "The copy could not be created." WordPress could not save the new post, for example because the database refused the write. Nothing was changed on the original.

= For developers =

* `perfdup_skip_meta_keys` (filter): the meta keys that are not copied.
* `perfdup_copy_title` (filter): the title given to the copy.
* `perfdup_post_copied` (action): runs after a copy is made, with the new and original post ids.

== Changelog ==

= 0.3.0 =
* Settings → Duplicate Page: the copy's status (Draft or Pending review), its title suffix (empty keeps the original title), the post types that show the copy links, and the admin-bar link on or off. The defaults match the previous behaviour.
* "Copy to a new draft" in the admin bar on a single post, page or product, for users who can edit it. A setting turns it off.

= 0.1.0 =
* First release. Copies a post, page or product as a draft and opens the copy in the editor. The original is never changed.
* "Duplicate" link under each row of the Posts, Pages and custom post type lists, for the posts you may copy.
* "Duplicate" in the block editor's options menu. It copies the saved post.
* "Duplicate" in Bulk Actions on those lists. Each ticked post you may copy becomes a draft; the rest are skipped.
* WP-CLI command `wp perfdup duplicate`, with `--user` (required) and `--porcelain`.
* Copies get a " (Copy)" title and a unique slug, and always start as drafts, whatever the original's status.
* WooCommerce products: the copy's SKU is empty, so it never duplicates the original's SKU. The copy has no variations; the original's variations are not copied.
* Stores its version (`perfdup_version`, not autoloaded) on activation and corrects it on upgrade, when the Plugins screen next loads. Nothing loads on the front end.
* Deleting the plugin removes `perfdup_version` on every site of a network. The copies you made are ordinary posts and stay.
