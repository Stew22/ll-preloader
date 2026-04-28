# Lime Light Preloader

High-performance frosted-glass page preloader for Woodmart and Elementor themes with WooCommerce Add-to-Cart exclusions. Fully customisable CSS, configurable timing, and a reset tool — all managed from the Lime Light Tool Box admin panel.

## Features

- **Frosted Glass Design** — Default preloader uses a CSS `backdrop-filter: blur()` frosted glass effect with the Lime Light brand logo
- **Theme Preloader Override** — Automatically disables competing preloaders from Woodmart (`#preloader`, `.wd-preloader`, `.woodmart-preloader`) and other common themes via CSS
- **Add-to-Cart Exclusion** — Detects WooCommerce Add-to-Cart AJAX calls and skips the preloader so it doesn't flash on product quantity updates
- **Configurable Timing** — Set minimum display duration and fade-out speed in the admin settings
- **Custom CSS** — Replace or extend the preloader CSS entirely from the admin panel; defaults are restorable with one click
- **Modern Theme Support** — Uses `wp_body_open` for injection on themes that support it; falls back to `wp_footer` for older themes
- **Double-Output Guard** — `did_action('ll_loader_shown')` flag prevents duplicate output when both hooks fire
- **Body Class** — Adds `ll-preloader-active` to `<body>` for theme-level CSS targeting during load
- **Lime Light Tool Box Integration** — Sub-menu under the Lime Light Tool Box parent (requires `lime-light-toolbox-core`)

## Requirements

- WordPress 5.8+
- PHP 7.4+
- `lime-light-toolbox-core` plugin (for the parent menu)

## Installation

1. Activate `lime-light-toolbox-core` first
2. Upload the `ll-preloader` folder to `/wp-content/plugins/`
3. Activate via **Plugins → Installed Plugins**
4. Go to **Lime Light Tool Box → Preloader** to configure

## Configuration

| Setting | Description |
|---------|-------------|
| Custom CSS | Full preloader CSS; override the frosted glass defaults |
| Min Duration | Minimum milliseconds the preloader is shown before fading |
| Fade Duration | Milliseconds for the fade-out animation |
| Reset | Restore the default CSS with one click |

## Customising the Preloader

Replace the default CSS with your own in the **Preloader Settings** panel. The preloader HTML structure is:

```html
<div id="ll-preloader">
  <div class="ll-loader-inner">
    <!-- Logo or spinner goes here -->
  </div>
</div>
```

## Author

Domonique Dantu
