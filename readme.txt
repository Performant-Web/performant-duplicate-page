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

Performant Duplicate Page is in development and not yet released.

* Duplicate several posts, pages or products at once from Bulk Actions; every copy is a draft.
* Copy from the command line: `wp perfdup duplicate <id>... --user=<id|login>`.

== Frequently Asked Questions ==

= Can I copy from WP-CLI? =

Yes. Run `wp perfdup duplicate <id>... --user=<id|login>`. The `--user` flag is required: without it the command stops with "A user is required" and copies nothing. Each copy is a draft, made by the same rules as the row link. The command prints one line per copy with its new id. With `--porcelain` it prints only the new ids, one per line.

If an id cannot be copied, for example because it does not exist or is in the trash, the command prints a warning for that id and exits with a non-zero status. The other ids are still copied.

== Changelog ==

= 0.1.0 =
* In development.
* Adds a "Duplicate" link under each row of the Posts, Pages and custom post type lists, for the posts the user may copy. It opens the copy's editor on a new draft.
* With WooCommerce, a copied product has an empty SKU, so it never duplicates the original's SKU; the original keeps its SKU. The copy is a draft and has no variations: the original's variations are not copied.
* Stores its version (`perfdup_version`, not autoloaded) on activation and corrects it on upgrade, when the Plugins screen next loads, so no other admin screen makes an extra query. It is the only option the plugin stores. Nothing loads on the front end and no notices are shown.
* Deleting the plugin removes `perfdup_version`, on every site of a network. The copies you made are ordinary posts and stay.
