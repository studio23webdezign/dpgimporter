# DPG MyHome Importer

A WordPress plugin for importing Dormehl Phalane Property Group (DPG) listings into MyHome-theme listing posts.

## Status

Initial development scaffold. The MyHome theme archive is available in the companion repository at `studio23webdezign/PropertyDesk/myhome.zip`; final metadata keys and gallery conventions must be verified against that source before production use.

## Design goals

- Import complete listing narrative and structured property facts.
- Create/update listings idempotently using the DPG listing reference.
- Map price, offer type, property type, location, rooms, sizes, features, and agent details.
- Preserve image URLs and import every valid gallery image as a WordPress attachment.
- Keep original DPG URL and source reference on the listing.
- Never fabricate addresses, map coordinates, or property facts.
- No deletion of existing listings during import.

## Installation

1. Download the plugin ZIP from GitHub Releases (once a release is published), or zip the `propertydesk-dpg-myhome-importer` directory.
2. Upload it under **WordPress → Plugins → Add New → Upload Plugin**.
3. Activate **DPG MyHome Importer**.
4. Use the DPG Importer screen under the WordPress admin menu.

## Input format

The REST endpoint accepts a JSON object with a `listings` array. Each listing may include `title`, `description`, `price`, `offer_type`, `property_type`, `address`, `city`, `suburb`, `province`, `bedrooms`, `bathrooms`, `garages`, `floor_size`, `land_size`, `features`, `agent`, `reference`, `url`, `latitude`, `longitude`, and `images`.

The REST route is `/wp-json/dpg-myhome/v1/import`. It is restricted to users with the `manage_options` capability and a valid WordPress REST nonce or authenticated administrator session.

## Development

Run PHP syntax validation with:

```sh
php -l propertydesk-dpg-myhome-importer/propertydesk-dpg-myhome-importer.php
```

## Important

MyHome custom-field and taxonomy identifiers are theme-version-specific. The initial mapping is configurable and should be checked against the supplied MyHome source archive before using this plugin on the live site.
