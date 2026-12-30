# Ezz Contact Buttons

Floating WhatsApp and call buttons for WordPress, with separate Arabic and English messages.

![Ezz Contact Buttons](screenshots/contact-buttons.png)

## Features

- WhatsApp button, call button, or both
- One WhatsApp message for Arabic pages and another for the rest, chosen by the page language
- Follows the page direction: the position flips on right-to-left pages
- Show on all screens or small screens only, and hide on chosen pages
- Accepts numbers typed with Arabic digits
- One small stylesheet and no JavaScript

## How to use

1. Install and activate the plugin.
2. Go to **Settings > Contact Buttons**.
3. Add the WhatsApp number with the country code, a phone number, or both, and save.

## For developers

Hide the buttons with your own rule:

```php
add_filter( 'ezzcb_is_visible', function ( $visible ) {
	return is_front_page() ? false : $visible;
} );
```

## Requirements

WordPress 6.4 or later and PHP 7.4 or later.

## License

[GPL-2.0-or-later](LICENSE)

Made by [Abdelrahman Ezz](https://abdelrahman-ezz.com/).
