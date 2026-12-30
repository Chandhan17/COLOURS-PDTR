# COLOURS Core

Core functionality for the COLOURS men's fashion e-commerce site.

## Requirements

- WordPress.
- WooCommerce is optional. When available, this plugin declares compatibility with High-Performance Order Storage (HPOS).

## Structure

- `colours-core.php` contains the plugin header, security guard, bootstrap, and lifecycle hook registration.
- `includes/class-colours-core.php` contains the prefixed plugin class and HPOS compatibility declaration.
- `includes/class-colours-core-product-category-thumbnails.php` manages product category thumbnails from published products.
- `includes/class-colours-core-featured-collections.php` registers and manages Featured Collections in the admin dashboard.

## Product category thumbnails

When a product is created or updated, its assigned categories are queued for recalculation at the end of the request. Each category uses the featured image of its most recently modified published product with a valid image. Category changes, featured image changes, status changes, product deletion, and deletion or trashing of a referenced image attachment also queue the affected categories. The configured default product category is excluded.

The WooCommerce `thumbnail_id` term metadata is updated through WordPress term metadata APIs. A separate term metadata marker records thumbnails managed by this feature so an empty category's unrelated thumbnail is not removed. No custom tables are created.

## Manual test cases

1. Create a published product with a featured image and one category; that category should use the product image.
2. Update an existing published product's image; its categories should use the new image.
3. Update a published product without changing its image; its categories should be recalculated and the product should take precedence when it is now most recently modified.
4. Assign a published product to multiple categories; each assigned category should be recalculated.
5. Remove a product's featured image; its categories should use the next most recently modified eligible product, or have the managed thumbnail removed if none remains.
6. Move a product to another category; both the former and new categories should be recalculated.
7. Permanently delete a product; its former categories should be recalculated.
8. Leave a category with no eligible published products; an automatically managed thumbnail should be removed, while an unrelated thumbnail should remain.
9. Trash or delete a featured image attachment; products that reference it should no longer supply that image as a category thumbnail.

These are manual test scenarios; they are not an automated test suite.

## Featured collections

Featured Collections are managed from the WordPress dashboard using the `colours_collection` post type. The native title and excerpt provide the collection name and short description; the featured image is the banner. Select a WooCommerce product category in Collection Details and set the native Page Attributes order (lower numbers display first). Collections are not public frontend posts or archives.
