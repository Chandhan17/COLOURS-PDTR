# COLOURS Core

The initial foundation for the COLOURS men's fashion e-commerce site.

## Requirements

- WordPress.
- WooCommerce is optional. When available, this plugin declares compatibility with High-Performance Order Storage (HPOS).

## Structure

- `colours-core.php` contains the plugin header, security guard, bootstrap, and lifecycle hook registration.
- `includes/class-colours-core.php` contains the prefixed plugin class and HPOS compatibility declaration.

This starter does not create database tables or implement store features. Activation and deactivation currently perform no setup or cleanup.
