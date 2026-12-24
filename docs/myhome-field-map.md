# MyHome field mapping

This file is the single checklist for validating theme-specific fields before release.

## Candidate mappings (not yet source-verified)

| DPG field | Candidate MyHome meta key |
|---|---|
| Bedrooms | `myhome_5463` |
| Bathrooms | `myhome_5462` |
| Sale price | `myhome_130_myhome_13` |
| Rental price | `myhome_5974_myhome_13` |
| Land / erf size | `myhome_340` |
| Address | `myhome_153_address` |
| Latitude | `myhome_153_lat` |
| Longitude | `myhome_153_lng` |
| Garages | `myhome_15544` |
| Region taxonomy | `myhome_9508` |
| Subregion taxonomy | `myhome_15545` |
| Offer type taxonomy | `myhome_5495` |
| Property type taxonomy | `myhome_14` |
| Features taxonomy | `myhome_4661` |

Gallery candidates `myhome_344` and `myhome_145` are both written pending verification. The source theme must determine the canonical key and expected serialized value format.

## Verification source

The MyHome theme archive is stored in the companion repository at `studio23webdezign/PropertyDesk/myhome.zip`. Inspect the exact theme version's registration of listing meta fields, taxonomies, and gallery rendering before changing this table to verified status.

Do not infer coordinates, full street addresses, taxonomy IDs, or missing listing facts.
