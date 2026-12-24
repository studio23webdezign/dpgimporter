=== DPG MyHome Importer ===
Contributors: propertydesk
Tags: dpg, myhome, real-estate, property-import
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later

Imports DPG property listing data into MyHome listing posts. Includes reference-based update handling and gallery image downloading.

== Installation ==
1. Upload the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open DPG Importer in the WordPress admin menu.
4. Paste a JSON object containing a listings array and import.

== Security ==
Import is restricted to administrators with manage_options capability. Requests use the WordPress REST nonce.

== Notes ==
MyHome metadata identifiers and gallery handling are currently centralized in the plugin and must be validated against the exact MyHome theme version before production use.
