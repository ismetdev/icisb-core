=== ICISB Core ===
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.0.0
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
* Consultancy services and Corporate Training offers, with Service and FAQ schema.
* People (board, management, consultants), shown only when the theme asks for them.
* Shortcodes for Elementor pages, with theme-overridable templates.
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

= 2.0.0 =
* New: Consultancy Services and Corporate Training post types, with a structured field editor, hub pages at /consultancy/ and /corporate-training/, and the icisb_get_service and icisb_get_services functions.
* New: People post type with groups and drag to reorder, and the icisb_get_people function. Not public.
* New: shortcodes icisb_programmes, icisb_news, icisb_calendar, icisb_form, icisb_site_detail, icisb_socials and icisb_services, with templates a theme can override.
* New: Service and FAQPage schema added to the Yoast graph, and service text counted in the Yoast analysis.
* New: ?service=<id> preselects the topic on the Corporate and General forms. Each form can send the visitor to a page after sending.
* New: optional registration link on events.
* New: settings for the page each service Enquire button opens.
* Change: the roles are shown as Training Manager and Content Editor. Internal role names are unchanged.
* Change: the news shortcode with events_only shows upcoming events, soonest first.
* Sample data adds two sample services of each type. The Help page has four new topics.
* All version 1 data, settings and functions keep working.

= 1.0.1 =
* Add updates from GitHub releases, using the icisb-core.zip release file.
* Bundle Plugin Update Checker 6.0 (MIT licence).
* The full cleanup block in uninstall.php also clears the update checker data.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 2.0.0 =
Adds services, people and shortcodes. Open wp-admin once after the update so new roles and addresses are set up. No version 1 data changes. Take a backup first.

= 1.0.1 =
Adds updates from GitHub releases. No settings or data change.

= 1.0.0 =
First release.
