# Rolling back Performant Duplicate Page

The plugin changes almost nothing. Going back to an earlier version, or removing the plugin, is safe. The copies you made stay, because they are ordinary posts.

## What the plugin leaves in the database

| What | Where | Removed by |
| --- | --- | --- |
| The version, `perfdup_version` (not autoloaded) | `wp_options`, one row per site | Deleting the plugin (`src/Uninstall.php`, run from `uninstall.php`). On a network, every site is cleaned. |
| Copies you made | ordinary posts, created as drafts (you may publish them later) | Not removed. Delete them yourself from the Posts, Pages or product list. |

The plugin writes nothing else. It creates no tables, no user meta, no cron events and no scheduled jobs. It never writes to the original post: the original is only read (`src/Copier.php`). A copy's meta and terms are copied from the original, so they are ordinary post meta and terms, not plugin data.

To find the copies, look for the title suffix " (Copy)". A title you have since changed will not show it.

## What deactivating does

Nothing. The plugin has an activation hook (`src/Plugin.php`) and no deactivation hook. It flushes no rewrite rules, so permalinks are unchanged. Deactivating stops the Duplicate links, the Bulk Actions entry, the block editor menu entry and the WP-CLI command. Copies already made are unaffected.

## Going back to an earlier version

No plugin release before 0.1.0 exists, so there is no earlier zip to return to for 0.1.0. To remove 0.1.0, follow "Removing the plugin" below.

For a later release, if you need an earlier zip:

1. Keep the zip of the version you are leaving, and the zip of the version you want.
2. Deactivate the plugin, then upload the earlier zip under Plugins, Add New, Upload Plugin, and replace the installed copy.
3. Activate it.

No release stores data that a version change must convert, so no migration runs in either direction. The stored version is rewritten to the installed version the next time the Plugins screen loads; it does not affect anything else.

## Removing the plugin

1. Deactivate the plugin.
2. Delete it from the Plugins screen.

Deleting runs `uninstall.php`, which removes `perfdup_version` from every site on the network. Nothing else is removed. Your copies remain as drafts, as ordinary posts.

If you only deactivate, the version option stays in the database. That is harmless; deleting the plugin removes it.
