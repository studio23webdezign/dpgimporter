=== DPG MyHome Importer ===
Contributors: propertydesk
Tags: dpg, myhome, real-estate, property-import
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later

Imports DPG property listings into MyHome listing posts. Includes agent catalogue crawling, reference-based updates, structured source metadata, taxonomy assignment and native MyHome image galleries.

== Installation ==
1. Download the dpg-myhome-importer ZIP build from the GitHub Actions artifact.
2. Upload it through Plugins > Add New > Upload Plugin.
3. Activate the plugin.
4. Open DPG Importer in the WordPress admin menu.
5. Use "Inspect MyHome configuration" to report the active MyHome post type, taxonomies, registered metadata and existing listing metadata keys.
6. Use "Preview catalogue" first. It scans the agent 18431 catalogue and displays a sample without creating posts.
7. Use "Import all DPG listings" to create or update listings in sequential five-listing batches.

== Catalogue source ==
The catalogue source is https://www.dpgprop.co.za/results/agent/18431/.
The crawler follows paginated catalogue results and fetches each property page. Numeric DPG listing IDs are used for deduplication. Five listings are processed per request to reduce timeout risk. The plugin does not delete listings.

== MyHome integration ==
The supplied MyHome WordPress export confirms:
- Listing post type: myhome_listing
- Property type taxonomy: myhome_14
- Offer type taxonomy: myhome_5495
- Listing gallery meta key: myhome_145 (serialized attachment ID array)

The supplied export does not establish the active MyHome custom-field IDs for price, bedrooms, bathrooms, floor size or erf size. These values are retained in _pd_dpg_fields and individual _pd_dpg_* metadata rather than written to guessed MyHome field IDs. A final mapping to the live site's configured MyHome fields requires inspecting that site's MyHome field configuration.

== Images ==
Image URLs are extracted from the listing page's CloudFront media gallery and downloaded into the WordPress Media Library. The first imported image becomes the featured image; all imported attachment IDs are written to myhome_145. The crawler filters obvious agent, map and logo images.

== Security and safety ==
Catalogue and JSON imports require an administrator with manage_options capability and a valid WordPress REST nonce. The crawler performs read-only requests to DPG. Existing matching listings are updated; no existing posts or attachments are deleted.

== Important ==
Use the preview before importing. DPG website content and photographs may be subject to the source site's terms and copyright; confirm you have permission to republish the material on your site.
