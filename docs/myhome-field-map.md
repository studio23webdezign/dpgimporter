# MyHome field mapping

## Confirmed from the site's own WordPress export

The export `northernrealityestate.WordPress.2026-12-24.xml` in `studio23webdezign/PropertyDesk` contains three `myhome_listing` records. The first record establishes these native structures:

| Purpose | Confirmed key | Evidence |
|---|---|---|
| Listing post type | `myhome_listing` | WXR post_type |
| Property type | `myhome_14` | WXR category domain; sample term Farm |
| Offer type | `myhome_5495` | WXR category domain; sample term For Sale |
| Listing gallery | `myhome_145` | WXR postmeta; PHP-serialized array of attachment IDs |
| Featured image | `_thumbnail_id` | Standard WordPress featured image metadata |

The theme templates call the current listing model's `getImages()` and `getMainImage()` methods. The imported WXR confirms that MyHome's gallery is represented by attachment IDs in `myhome_145`. The plugin now writes that key and sets the featured image.

## Source fields retained

The sample export also records DPG data using these source metadata names:

- `_pd_dpg_source_id`
- `_pd_dpg_source_url`
- `_pd_dpg_fields`
- `_pd_dpg_price`
- `_pd_dpg_location`
- `_pd_dpg_bedrooms`
- `_pd_dpg_bathrooms`
- `_pd_dpg_floor_size`
- `_pd_dpg_erf_size`
- `_pd_dpg_imported_at`

The importer stores structured DPG fields under these compatible names and additionally keeps a normalized source payload for future remapping.

## Not yet verified

The supplied `myhome.zip` is the parent theme. It uses model objects supplied by the MyHome core plugin; that core plugin's custom-field registration/storage implementation is not included in this archive. The WXR sample does not contain the configured MyHome field IDs for bedrooms, bathrooms, price, garages, land size or floor size.

Do not write guessed IDs such as `myhome_5463`, `myhome_5462`, `myhome_130_myhome_13`, `myhome_340`, or `myhome_15544`. Those are intentionally not used by the importer until the live MyHome field configuration can be inspected.

## Location rules

DPG's visible location is generally an area/city, not a street address. The importer must not invent street addresses or latitude/longitude. It retains the source location as DPG metadata.
