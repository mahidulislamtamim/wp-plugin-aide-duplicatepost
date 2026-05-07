=== Aide :: Duplicate Post ===
Contributors: aide247
Tags: duplicate, clone, post, page, editor
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Duplicate WordPress posts and pages from the admin list screen.

== Description ==

Aide :: Duplicate Post adds a **Duplicate** row action in:

* Posts -> All Posts
* Pages -> All Pages

When clicked, it creates a new draft and opens it in the editor.

Copied data includes:

* Title, content, excerpt
* Parent/menu order
* Comment and ping status
* Password and filtered content
* Taxonomies/terms
* Post meta (except internal lock/last/old-slug keys)

Security and compatibility:

* Capability checks based on post type permissions
* Nonce verification for duplicate requests
* Safe redirect after completion

== Installation ==

1. Upload `aide-duplicatepost` to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Posts** or **Pages** and use the **Duplicate** row action.

== Frequently Asked Questions ==

= Which post types are supported? =

By default, this plugin duplicates only standard `post` and `page` items.

= Does it copy featured images? =

Yes. Featured image association is preserved through copied post meta.

= Does it publish duplicates automatically? =

No. Duplicates are created as **Draft**.

== Changelog ==

= 1.0.0 =

* Initial release.

== Upgrade Notice ==

= 1.0.0 =

Initial release.
