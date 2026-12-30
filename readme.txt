=== Performant Duplicate Page ===
Tags: duplicate page, duplicate post, clone, copy, duplicate product
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Copy a post, page or product as a draft in one click. It loads nothing on your site's front end, shows no notices and changes nothing else.

== Description ==

Copy a post, page or product as a draft. The original is never changed.

* "Duplicate" link under each row of the Posts, Pages and custom post type lists, for the posts you may copy. It makes the draft and opens it in the editor.
* "Duplicate" in the block editor's options menu. It copies the saved post; unsaved edits are not copied.
* "Duplicate" in Bulk Actions on those lists. Each ticked post you may copy becomes a draft, and you land on the list of drafts. Posts you may not copy are skipped without a message.
* Copy from the command line: `wp perfdup duplicate <id>... --user=<id|login>`.

You may copy a post when you can edit it and can create posts of its type.

== Frequently Asked Questions ==

= What does a copy contain? =

The title with " (Copy)" added, the content, excerpt, password, comment and ping settings, menu order, parent page, page template, post format, every taxonomy term (categories, tags and custom taxonomies) and all post meta, including builder data stored as post meta. The copy's author is you. Its slug is made unique, for example `my-page-2`. A featured image is the same media file, not a new copy of it.

= What is not copied? =

Comments, edit locks, the slug and date history used for redirects, the media files themselves (the copy points to the same attachments), and product variations. A copied WooCommerce product has an empty SKU; the original keeps its SKU. Layouts that a page builder stores in its own database tables, rather than in post meta, are not copied.

= Does it add settings, notices or front-end code? =

No settings page, no admin-bar item and no notices. The one exception: if your WordPress or PHP version is below the minimum, the Plugins screen shows a notice saying so. Nothing loads on the front end. The plugin stores one option, `perfdup_version`.

= Can I copy from WP-CLI? =

Yes. Run `wp perfdup duplicate <id>... --user=<id|login>`. The `--user` flag is required: without it the command stops with "A user is required" and copies nothing. Each copy is a draft, made by the same rules as the row link. The command prints one line per copy with its new id. With `--porcelain` it prints only the new ids, one per line.

If an id cannot be copied, for example because it does not exist or is in the trash, the command prints a warning for that id and exits with a non-zero status. The other ids are still copied.

== Changelog ==

= Unreleased =
* Deleting the plugin also removes its settings option (`perfdup_settings`) on every site of a network.

= 0.1.0 =
* First release. Copies a post, page or product as a draft and opens the copy in the editor. The original is never changed.
* "Duplicate" link under each row of the Posts, Pages and custom post type lists, for the posts you may copy.
* "Duplicate" in the block editor's options menu. It copies the saved post.
* "Duplicate" in Bulk Actions on those lists. Each ticked post you may copy becomes a draft; the rest are skipped.
* WP-CLI command `wp perfdup duplicate`, with `--user` (required) and `--porcelain`.
* Copies get a " (Copy)" title and a unique slug, and always start as drafts, whatever the original's status.
* WooCommerce products: the copy's SKU is empty, so it never duplicates the original's SKU. The copy has no variations; the original's variations are not copied.
* Stores its version (`perfdup_version`, not autoloaded) on activation and corrects it on upgrade, when the Plugins screen next loads. It is the only option the plugin stores. Nothing loads on the front end.
* Deleting the plugin removes `perfdup_version` on every site of a network. The copies you made are ordinary posts and stay.
