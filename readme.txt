=== ICISB Core ===
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Data and logic for the IIUM Consultancy and Innovation Sdn. Bhd. website.

== Description ==

Holds the site's data and logic. The theme does all design.

* Training programmes with sessions, filters and registration.
* Events on normal posts.
* Partners and clients, shown only after approval.
* Register, Corporate Training and General enquiry forms. Entries are saved,
  emailed, exported and deleted, with consent recorded.
* Site contact details and form email routing in one place.
* Staff roles, image approval, Course and Event schema, and redirects.

Works with Yoast SEO, which stays the only SEO plugin.

== Installation ==

1. Upload the plugin and activate it.
2. In ICISB Settings, enter the site details, or import a settings file.
3. Set both form routing emails. An empty field sends to the site admin email.
4. Choose the privacy policy page. Turn on approval only after legal review.
5. In Yoast SEO, set the organisation name and logo.
6. Check the Redirects list.

Deleting the plugin keeps all data.

== Updates ==

The plugin checks the public GitHub releases of ismetdev/icisb-core for a new
version and offers it on the Plugins screen. No token is needed. The check
runs in the admin area and in scheduled tasks, never on public pages. It sends
the usual WordPress request headers to github.com and no form or entry data.
If GitHub cannot be reached, the site works as normal.

== Credits ==

Updates use Plugin Update Checker by Janis Elsts, version 6.0, MIT licence.
https://github.com/YahnisElsts/plugin-update-checker
The licence text is in lib/plugin-update-checker/license.txt.

== Changelog ==

= 1.0.1 =
* Add updates from GitHub releases, using the icisb-core.zip release file.
* Bundle Plugin Update Checker 6.0 (MIT licence).
* The full cleanup block in uninstall.php also clears the update checker data.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
Adds updates from GitHub releases. No settings or data change.

= 1.0.0 =
First release.
