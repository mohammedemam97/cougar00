# COUGAR (static site)

Storefront for COUGAR accessories and devices. Static HTML, CSS and JavaScript, no database and no server code.

## Deploy on Cloudflare Pages

1. Push this repository to GitHub.
2. Cloudflare dashboard, Workers & Pages, Create, Pages, Connect to Git, pick the repo.
3. Build command: leave empty. Build output directory: `/` (root).
4. Deploy.

## Where the products live

All 64 products are in `assets/data/catalog.js`. Edit that file to change prices, stock, descriptions or images. Categories and brands are generated from the same data.

## Known limits

- Checkout (`js/cart.js`, `js/checkout.js`) and the contact form (`contact.html`) call PHP endpoints that are not included. They need a server or a serverless function (for example a Cloudflare Pages Function) to work.
- Some product images are hosted on Unsplash and load from their CDN.
