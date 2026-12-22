# Venscora LK branding reference

## Approved artwork

The website uses the two approved source images supplied for Venscora LK:

- Image 1: the horizontal angular-V wordmark with the smaller teal `LK` treatment.
- Image 2: the standalone layered navy-teal V with integrated checkmark.

These PNGs are authoritative. Their colours, gradients, typography, proportions and composition are preserved; no alternate logo concept, signal bars or reconstructed wordmark is used.

## Asset locations

- Primary wordmark: `public/images/branding/logo.png`
- Standalone icon: `public/images/branding/logo-icon.png`
- Favicon: `public/favicon.ico`
- 16px favicon: `public/favicon-16x16.png`
- 32px favicon: `public/favicon-32x32.png`
- Apple touch icon: `public/apple-touch-icon.png`

The supplied artwork contains raster gradients and anti-aliased typography. An approximate traced SVG would not preserve the approved design accurately, so the optimized PNG assets are used directly rather than embedding PNG data in an SVG.

## Colour and typography

The approved artwork uses a deep navy wordmark/V with a teal checkmark and `LK` accent. The supplied images are the source of truth for those exact colour values and gradient treatment. Do not recolour, flatten, outline, shadow or otherwise alter the artwork.

The wordmark typography is part of the approved raster artwork. Do not recreate the text with a substitute web font or duplicate the V in the wordmark.

## Component and integration

Use `resources/views/components/application-logo.blade.php` for all logo placements. It supports the existing `variant`, `icon`, `alt` and CSS class API, while resolving to the approved PNG wordmark or standalone icon. Use Laravel's `asset()` helper through the component; do not add external URLs or base64 data.

The wordmark is integrated into the shared authenticated header, login page and printable comparison reports. The standalone icon supplies the favicon, browser bookmark icon and Apple touch icon. The existing application has no desktop sidebar or additional password recovery/email-verification pages.

## Recommended display sizes

- Desktop header: approximately 150–190px wide, maximum 44px high.
- Mobile header: approximately 110–145px wide, maximum 36px high.
- Login page: approximately 200–240px wide, maximum 70px high.
- Printed reports: approximately 120–160px wide.
- Favicon/touch icon: use the generated square assets without stretching.

Always preserve aspect ratio, keep the transparent background, and leave clear space around the artwork. Do not add taglines, effects, decorative elements or additional text.
