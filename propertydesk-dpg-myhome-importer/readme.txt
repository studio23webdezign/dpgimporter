=== DPG MyHome Importer ===
Contributors: propertydesk
Tags: dpg, myhome, real-estate, property-import
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.6.2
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

Price values are parsed from visible page text only, with embedded scripts, styles and noscript blocks excluded. The asking price is read before the Monthly Bond Repayment section, preventing bond estimates, CSS/font strings or adjacent property-size digits from being interpreted as the asking price. The numeric amount is saved to myhome_130_myhome_13 as a decimal string (for example, 28500000.00), matching the existing MyHome record. POA or missing prices clear the native numeric price key so an old value is not left displayed. Each import response reports the raw source price and saved numeric MyHome value. The read-only inspection also compares stored DPG source price to the native MyHome price and reports whether they match.

== Images ==
Image URLs are extracted from DPG's JavaScript galleryImages array as well as visible image markup. DPG provides responsive image variants; the importer deduplicates them by original asset and selects the highest available resolution, rather than importing multiple thumbnail sizes of the same photo. Agent portraits, maps, logos, office/theme images, brochures and undefined assets are excluded. The importer downloads the actual property photos into the WordPress Media Library, writes their attachment IDs to the MyHome gallery key myhome_145, and uses the first photo as the featured image. Import responses report requested/imported/reused images, failures, warnings, gallery count and attachment IDs. The read-only inspection verifies that the MyHome gallery IDs resolve to WordPress attachments, reports attachment MIME types, and shows sample filenames and source photo URLs.

DPG currently serves listing gallery images in AVIF format. The plugin retains AVIF originals as image attachments even where the server cannot generate AVIF thumbnails, and reports that condition as a warning. The read-only MyHome diagnostic now reports WordPress version and image-editor support for JPEG, PNG, WebP, AVIF and GIF. Check the AVIF status before a bulk import; WordPress AVIF processing depends on the server's GD or Imagick support.

== Security and safety ==
Catalogue and JSON imports require an administrator with manage_options capability and a valid WordPress REST nonce. The crawler performs read-only requests to DPG. Existing matching listings are updated; no existing posts or attachments are deleted.

== Important ==
Use the preview before importing. DPG website content and photographs may be subject to the source site's terms and copyright; confirm you have permission to republish the material on your site.
