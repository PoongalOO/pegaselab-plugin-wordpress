=== PégaseLab ===
Contributors: poongaloo
Tags: education, escape game, trail, embed, block
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Shows the card of a PégaseLab catalogue trail in your posts and pages, and lets visitors play it without leaving your site.

== Description ==

[PégaseLab](https://pegaselab.org) is a platform for creating educational trails: treasure hunts, escape games, guided tours… Trails published in its catalogue can be shared with everyone.

This plugin shows the **card** of a catalogue trail in a post or a page: image, type, title, school levels, author, description, subjects, licence, and a **Play** button. The game opens in the post, below the card, in full screen or in a new tab.

* **Block:** the *PégaseLab trail* block searches the catalogue and shows a preview of the card.
* **Shortcode:** `[pegase code="27xwn"]`, with the optional settings `jeu="non"`, `mode="article|pleinecran|onglet"` and `hauteur="600"`.
* **Your look:** colours, corner radius and displayed items in Settings > PégaseLab, CSS variables, or your own template in your theme (`pegaselab/carte.php`).
* **Only trails published in the PégaseLab catalogue can be embedded.**

= Privacy =

The card is built by your site's server: the trail data is cached for an hour and its image is copied to `wp-content/uploads/pegaselab/`. Displaying the card does not make visitors contact PégaseLab.

Visitors contact the PégaseLab portal only when they click **Play**: the game iframe is created at that moment. The portal then counts the game separately, with the domain of your site (never the address of the page), so that the author of the trail can see on which sites it is played.

= External service =

This plugin uses the PégaseLab portal ([pegaselab.org](https://pegaselab.org), or the portal set in Settings > PégaseLab):

* your site's server reads the trail data (`/api/integration/v1/parcours/{code}`), its image and, in the editor, catalogue search results (`/api/integration/v1/parcours?q=…`);
* the visitor's browser loads the game (`/integrer/{code}`) only after clicking Play, and the QR code image if it is displayed.

== Installation ==

1. Upload the `pegaselab` folder to `wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin.
3. If needed, adjust it in Settings > PégaseLab.
4. Add the *PégaseLab trail* block to a post, or write `[pegase code="…"]`.

== Frequently Asked Questions ==

= Where do I find the code of a trail? =

On the trail's page in the [PégaseLab catalogue](https://pegaselab.org/catalogue/). The *Embed* button of that page also gives the shortcode. In the block editor, the *PégaseLab trail* block searches the catalogue for you.

= Can I embed a trail that is not in the catalogue? =

No. Only trails published in the PégaseLab catalogue can be embedded. Ask the author to publish it.

= The author changed the trail: is my card up to date? =

The trail data is read again at most an hour after the change. The game itself is always the latest published version.

= Can I use another portal than pegaselab.org? =

Yes, set its address in Settings > PégaseLab, or define `PEGASELAB_PORTAIL` in `wp-config.php`.

== Changelog ==

= 1.0.0 =
* First version: *PégaseLab trail* block with catalogue search, `[pegase]` shortcode, settings page, theme template, English and French.
