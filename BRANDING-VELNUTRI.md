# VELNUTRI Brand & Setup Notes

**Brand:** VELNUTRI  
**Positioning:** Personal Nutrition & Meal Management Platform  
**Tagline:** Nourish Better, Live Smarter.

## Visual identity

- Forest Green: `#173D35`
- Deep Green: `#245B49`
- Sage: `#DCE8D5`
- Warm Ivory: `#F7F7F1`
- Muted Gold: `#B69A70`

Logo assets:
- `public/images/velnutri-mark.svg` — compact brand mark
- `public/images/velnutri-logo.svg` — horizontal logo
- `public/favicon.svg` — browser favicon

## Local setup after receiving this project

1. Copy `.env.example` to `.env`.
2. Ensure `APP_NAME=VELNUTRI` is set in `.env`.
3. Install PHP dependencies with `composer install`.
4. Install frontend dependencies with `npm ci`.
5. Build frontend assets with `npm run build` (or use `npm run dev` while developing).
6. Run the usual Laravel key-generation, database migration, and local-server commands for your environment.

The `.env` file and Git metadata are intentionally not included in this handoff. Keep your own environment credentials private.
