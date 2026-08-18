=== Notices Drawer ===
Contributors: poseidonas
Tags: admin notices, dashboard, clean up, admin, notices
Requires at least: 6.7
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Collects admin notices into one collapsible drawer and names the plugin each notice came from. No JavaScript.

== Description ==

Fifteen plugins with one notice each turn the dashboard into a wall of boxes. WordPress has no registry of notices, so there is no way to ask what is on the screen or who put it there.

This plugin runs each registered notice callback on its own and captures what it prints, which means it knows exactly which plugin, theme or must-use plugin produced every notice without ever parsing somebody else's markup. Notices that do not need to be in your way move into a single collapsible drawer at the top of the screen, and opening it shows them exactly as their authors printed them.

Nothing happens until you switch collecting on. A fresh installation changes no screen at all.

The drawer is a plain HTML details element. No script, no dialog, no interception of clicks.

Always visible by default: error notices, everything printed by WordPress itself, and the Settings API feedback, which WordPress prints after the notice hooks and which therefore never passes through this plugin at all.

A separate list can hide a source completely, for the plugin that asks for a five star review on every screen. That also hides everything else it prints, so it is deliberately kept apart from the drawer.

The plugin reports its installation URL to the author on activation, on deactivation and once a week for support and update purposes. Each report carries a random installation key generated locally on first use. No content, user data or personal data are sent. Define ICXCNIKA_REGISTRY_DISABLE as true in wp-config.php to turn the reporting off.

Updates are delivered from GitHub Releases.

== Installation ==

1. Upload the plugin folder to wp-content/plugins or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Settings > Notices and switch collecting on.

== Frequently Asked Questions ==

= Will it hide an error I need to see? =

Error notices stay in place by default, and so does everything printed by WordPress. The drawer always states how many notices it holds and which plugins they came from.

= Does it need JavaScript? =

No. The drawer is an HTML details element.

= Will "Settings saved" end up in the drawer? =

No. WordPress prints that message after the notice hooks have run, so the plugin never sees it.

= A plugin adds its notice very late and it is not collected. =

Callbacks registered after the admin header has started printing are left alone on purpose, and appear normally.

== Changelog ==

= 1.0.0 =
* Initial release.
