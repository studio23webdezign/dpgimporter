=== DPG MyHome Importer ===
Contributors: propertydesk
Tags: dpg, myhome, real-estate, property-import
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.5.1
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
The site's live diagnostics and Add New Listing screenshots confirm these structures (some numeric ID matches are provisional pending the remaining checks):
- Listing post type: myhome_listing
- Property type taxonomy: myhome_14
- Offer type taxonomy: myhome_5495
- Region taxonomy: myhome_9508
- Subregion taxonomy: myhome_15545
- Features taxonomy: myhome_4661
- Price numeric meta key: myhome_130_myhome_13
- Bedrooms: myhome_15544
- Property Size candidate: myhome_340 (not written until Ha/m² unit is confirmed)
- Year Built: myhome_9733 (only when DPG provides a year)
- Location meta keys: myhome_153_address, myhome_153_lat, myhome_153_lng
- Listing gallery meta key: myhome_145 (attachment ID array)

The Add New Listing screenshots confirm the visible field labels. The sample listing values strongly match Bedrooms=4 and Year Built=2003. Property Size appears to use myhome_340 with a sample value of 123, matching the DPG listing's 123 Ha land size, but the importer does not write this field until the configured unit (Ha or m²) is confirmed. The IDs myhome_5462 and myhome_5463 both contain 3 in the sample, so Bathrooms versus Vehicle Spaces is still ambiguous; the importer does not write these until their field IDs are confirmed. Original Bathrooms, vehicle-space/garage, floor-size and land-size values remain preserved in _pd_dpg_fields and _dpg_source_payload.

== Images ==
Image URLs are extracted from the listing page's CloudFront media gallery and downloaded into the WordPress Media Library. The first imported image becomes the featured image; all imported attachment IDs are written to myhome_145. The crawler filters obvious agent, map and logo images.

== Security and safety ==
Catalogue and JSON imports require an administrator with manage_options capability and a valid WordPress REST nonce. The crawler performs read-only requests to DPG. Existing matching listings are updated; no existing posts or attachments are deleted.

== Important ==
Use the preview before importing. DPG website content and photographs may be subject to the source site's terms and copyright; confirm you have permission to republish the material on your site.
