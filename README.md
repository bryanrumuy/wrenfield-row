# Wrenfield Row

A WordPress block theme for a fictional property development: eight terraced houses on a quiet street in Bishopston, Bristol. The developer, the agents and all the prices are invented.

- **Live WordPress demo:** [open in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/bryanrumuy/wrenfield-row/main/blueprint.json). It runs a full WordPress install in your browser and takes 10 to 20 seconds to start. You land logged in as admin, so you can open **Homes** in the dashboard and change a price or mark a house as sold.
- **Static preview:** [bryanrumuy.github.io/wrenfield-row](https://bryanrumuy.github.io/wrenfield-row/). This is a plain HTML copy of the front page, so the form does not send.

## What is in the theme

- **Built for the Site Editor.** The theme uses `theme.json` v3, templates, template parts and patterns, so every section can be edited and rearranged in the block editor. No page builder is needed.
- **Homes as a custom post type.** Each house has a number, type, bedrooms, floor area, garden, price and status. The `[wrenfield_schedule]` shortcode builds the price table from these records, so the sales team updates availability in the admin rather than editing the page. A key plan above the table draws the terrace with each front door in its own colour, and hovering a row highlights its house (pure CSS, no JavaScript). Each unsold home has an Enquire link that pre-selects it in the form. Sold prices are struck through, and on phones the table turns into one card per home.
- **Enquiry form.**
  - Enquiries are saved as private posts and emailed to the site admin.
  - The form uses a nonce, a honeypot field and a per-IP rate limit (3 enquiries every 10 minutes).
  - All input is validated and sanitised on the server.
  - The home picker leaves out houses that are already sold.
- **Show home and street photos.** The hero shows the finished terrace, and an "Inside No. 4" section lays out the kitchen, main bedroom and garden in an editorial grid built from core Image blocks. Each photo carries the room size from the plans. The images are AI-generated CGI and are captioned as illustrative, as a developer would before the houses are built.
- **Drawings generated in code.** The two floor plans are SVGs created by `tools/draw.mjs`. They stay sharp at any size and weigh a few kilobytes.
- **Self-hosted font.** Archivo, a variable font with adjustable weight and width, is served from the theme. No requests go to Google Fonts.

## Run it locally

```bash
npx @wp-playground/cli server \
  --mount-dir ./theme/wrenfield /wordpress/wp-content/themes/wrenfield \
  --blueprint ./tools/blueprint.local.json --port 9400
```

To install it on an existing site, go to Appearance → Themes → Add New → Upload and choose `dist/wrenfield.zip`. When the theme is activated it creates the eight sample homes.

## Layout

```
theme/wrenfield/          the theme
  inc/                    homes post type, enquiry form, seed data
  patterns/               the front page sections
tools/draw.mjs            generates the SVG drawings
tools/export-static.mjs   builds docs/ (the static preview) from a running site
```

Design and build: Bryan Rumuy.
