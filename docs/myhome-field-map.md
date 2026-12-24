# MyHome field mapping

## Mappings identified on northernrealityestate.co.za

The live read-only diagnostic and supplied Add New Listing screenshots confirm these MyHome structures:

| Purpose | Key | Evidence |
|---|---|---|
| Listing post type | `myhome_listing` | Diagnostic confirms it is registered |
| Offer Type | `myhome_5495` | Registered taxonomy label |
| Property Type | `myhome_14` | Registered taxonomy label |
| Region | `myhome_9508` | Registered taxonomy label |
| Subregion | `myhome_15545` | Registered taxonomy label |
| Features | `myhome_4661` | Registered taxonomy label |
| Price | `myhome_130_myhome_13` | Existing listing stores `28500000.00`; live field is Price |
| Bedrooms | `myhome_15544` | Existing sample value `4`, matching DPG's four-bedroom listing |
| Property Size candidate | `myhome_340` | Existing sample value `123`, matching DPG's 123 Ha land size; not written until the configured unit is confirmed |
| Year Built | `myhome_9733` | Existing sample value `2003`; importer writes only when source exposes a year |
| Location address | `myhome_153_address` | Existing listing value |
| Location latitude | `myhome_153_lat` | Existing listing coordinate |
| Location longitude | `myhome_153_lng` | Existing listing coordinate |
| Gallery | `myhome_145` | Existing listing contains six WordPress attachment IDs |
| Featured image | `_thumbnail_id` | Standard WordPress featured image metadata |

The plugin writes Bedrooms and Year Built only when DPG supplies a year. Property Size remains preserved in source metadata until the field's configured unit (Ha or m²) is confirmed. The importer splits DPG city/suburb from the property URL and assigns Region/Subregion terms. It writes a location address but never guesses coordinates.

## Two numeric fields still need their IDs verified

The Add New Listing screenshot shows the labels **Bathrooms** and **Vehicle Spaces**. The existing listing record has two candidate values, both equal to `3`, under `myhome_5462` and `myhome_5463`. Since the sample values are identical, it is not possible to determine which key belongs to which label from the current evidence.

The importer intentionally does not write those two fields yet. It continues retaining DPG values for Bathrooms and Vehicle Spaces in `_pd_dpg_fields` and `_dpg_source_payload`.

To verify the IDs, open **MyHome Panel → Custom Fields** and use the Edit action for Bathrooms and Vehicle Spaces. The edit-page URL or field details can reveal which internal field ID each label uses. MyHome's support guide confirms these fields are configured from the Custom Fields panel and each field can be edited individually. See: https://support.myhometheme.net/support/solutions/articles/101000374065-how-to-add-new-property-field-and-configure-it-

## Size units

The example's Property Size value of `123` aligns with the DPG land size of `123 Ha`. The plugin does not write `myhome_340` yet: confirm the configured unit on the Property Size field first, because DPG land sizes can be expressed in hectares or square metres. Original values and units remain retained in DPG source metadata.

## Price and gallery safeguards

The asking price is extracted from visible page text before the DPG page's `Monthly Bond Repayment` section so the repayment estimate cannot be mistaken for the advertised price. The price pattern uses comma-separated thousands groups (the format shown on the verified DPG pages) and will not append adjacent land-size groups such as `222,600m²` to the asking amount. The read-only inspection compares `_pd_dpg_price` / `_dpg_source_payload.price` with `myhome_130_myhome_13`. A price such as `R28,500,000` is saved to `myhome_130_myhome_13` as `28500000.00`, matching the existing listing's decimal storage. POA and missing-price updates clear the native numeric field.

The complete DPG photo set is embedded in the page's JavaScript `galleryImages` array, not just visible `<img>` tags. The importer now reads that array, deduplicates responsive width/height variants by source asset, prefers the largest available rendition, and excludes agent photos, maps, logos, brochures and theme assets. It creates WordPress attachment records and writes their IDs to `myhome_145`. The live DPG page serves AVIF photos; the diagnostic reports whether the target WordPress server can process AVIF and generate thumbnails. Even without AVIF image-editor support, the plugin retains the original file as an image attachment and reports a warning.

## Source data and galleries

The importer retains the original DPG fields under:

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

It also stores a normalized source payload and original image URLs. The gallery is stored as an array of WordPress attachment IDs under `myhome_145`, with the first image used as the featured image.
