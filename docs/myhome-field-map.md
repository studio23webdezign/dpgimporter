# MyHome field mapping

## Confirmed on northernrealityestate.co.za

The live read-only diagnostic for the existing listing "123Ha Farm For Sale in Levubu" confirms these exact site structures:

| Purpose | Key | Evidence |
|---|---|---|
| Listing post type | `myhome_listing` | Diagnostic confirms post type is registered |
| Offer type | `myhome_5495` | Registered taxonomy label: Offer Type |
| Property type | `myhome_14` | Registered taxonomy label: Property Type |
| Region | `myhome_9508` | Registered taxonomy label: Region |
| Subregion | `myhome_15545` | Registered taxonomy label: Subregion |
| Features | `myhome_4661` | Registered taxonomy label: Features |
| Price numeric value | `myhome_130_myhome_13` | Existing listing value is `28500000.00`; MyHome REST examples expose the parent Price field as `myhome_130` |
| Location address | `myhome_153_address` | Existing listing address value |
| Location latitude | `myhome_153_lat` | Existing listing coordinate value |
| Location longitude | `myhome_153_lng` | Existing listing coordinate value |
| Gallery | `myhome_145` | Existing listing contains six WordPress attachment IDs |
| Featured image | `_thumbnail_id` | Standard WordPress featured image metadata |

The importer writes the verified Price, location address, taxonomy and gallery structures. DPG city/suburb values are parsed separately from the detail URL and mapped to Region/Subregion. Coordinates are written only when explicitly supplied; the importer does not guess map pins.

## Site-specific numeric fields still awaiting labels

The sample listing shows values under these additional keys:

| Key | Sample value | Current handling |
|---|---:|---|
| `myhome_15544` | `4` | Not written until the field label is confirmed |
| `myhome_5462` | `3` | Not written until the field label is confirmed |
| `myhome_5463` | `3` | Not written until the field label is confirmed |
| `myhome_340` | `123` | Not written until the field label/unit is confirmed |
| `myhome_9733` | `2003` | Not written until the field label is confirmed |
| `myhome_9694` | empty | Not written |
| `myhome_15544` | `4` | Not assumed to mean bedrooms without the configured label |

The DPG values for bedrooms, bathrooms, garages, land size and floor size remain preserved in `_pd_dpg_fields` and `_dpg_source_payload` until the actual field labels are confirmed. This avoids displaying a correct source value under the wrong MyHome heading.

## Source fields retained

The importer retains the original source data under:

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

It also stores a normalized source payload and original image URLs for future remapping.

## Mapping constraint

The supplied `myhome.zip` is the parent theme, not the companion MyHome core plugin that defines the custom-field labels and storage configuration. The live diagnostic reports the field keys and values but does not report their labels or units. Do not guess the meanings of the remaining numeric keys.
