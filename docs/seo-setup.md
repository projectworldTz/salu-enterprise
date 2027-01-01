Written for: the site owner and the developer who maintains the SALU DXBTZ website.

# SALU DXBTZ: search engine setup

## What the website provides

| Item | Where | Notes |
| --- | --- | --- |
| XML sitemap | `/sitemap.xml` | Published, indexable pages and priced products. Product photos are included as image entries. |
| robots.txt | `/robots.txt` | Blocks `/wp-admin/` (admin-ajax stays open) and points to the sitemap. If Settings > Reading has "Discourage search engines" ticked, every page is blocked. |
| Google verification | Customizer > SALU Contact & WhatsApp > Google Search Console verification code | Paste only the `content` value of the meta tag. |
| Titles and descriptions | Pages: the page editor, "SEO and social sharing" box. Products: the "Search and sharing" card in the product form. | Empty fields use the defaults in `inc/seo-meta.php` (pages) or a description built from the product name, category, price and availability. |
| Canonical URL | Every page | One canonical per page. WordPress's own canonical tag is removed so there is no duplicate. |
| Noindex | Search results, 404 pages, preview pages, the login page, and any page or product marked "hide from search engines" | Hidden items are also left out of the sitemap. |
| Structured data (JSON-LD) | Every page | Organization (LocalBusiness only when an address is entered), WebSite, WebPage or AboutPage or ContactPage, BreadcrumbList, Service (the three service pages), Product (priced products). |
| Ratings in structured data | Product pages | Included only when approved customer reviews exist. Nothing is generated. |
| Social previews | Open Graph and Twitter tags on every page | Image: the page's chosen image, else the first product photo, else the logo. |
| HTTPS | Visitors on http:// are sent to https:// | Only when the site address is https. Behind a proxy, the `X-Forwarded-Proto` header is respected. |
| Renamed product addresses | Product form, "Web address (URL slug)" | The old address returns a 301 to the new one. |
| Product photo ALT text | Product form, "Photo ALT text" | Used for every photo of that product. Falls back to the photo's own ALT text, then its title. |

## Google Search Console setup (manual steps)

These steps need your Google account, so they are not done by the website.

1. Open https://search.google.com/search-console and add the property. Use the address with https (the "URL prefix" option is the simplest).
2. Choose the HTML tag verification method. Copy the `content="..."` value only.
3. In the website: Appearance > Customize > SALU Contact & WhatsApp > Google Search Console verification code. Paste the value, then publish.
4. Return to Search Console and click Verify.
5. Under Sitemaps, submit `sitemap.xml` (the full address is https://YOUR-DOMAIN/sitemap.xml).
6. Check Pages > "Why pages aren't indexed" after a few days. Pages that are meant to be hidden should show as excluded.
7. Optional: under Shopping (merchant listings) and Rich results, run the URL inspection tool on one product page.

Do not expect results straight away. Google indexes new sites over days to weeks.

## Checks to run after deploying

- https://YOUR-DOMAIN/sitemap.xml opens as XML and lists the home page, the public pages and the priced products.
- https://YOUR-DOMAIN/robots.txt shows the sitemap line.
- One product page: view source, find one `<link rel="canonical">`, one `<meta name="description">` and a `application/ld+json` block.
- Paste a product page address into https://validator.schema.org and https://search.google.com/test/rich-results. Use the live address, not a local one.
- Share a product link in WhatsApp or Facebook's debugger (https://developers.facebook.com/tools/debug/) and check the picture and title.

## Server configuration (outside the theme)

- **Caching:** add browser caching for static files in `.htaccess` (for example, `Cache-Control: max-age=31536000` for images, CSS and JS with version numbers). The theme cannot set this.
- **Compression:** enable gzip or Brotli on the server.
- **Redirects:** if the site is also reachable under `www`, choose one version and add a 301 from the other in `.htaccess`.
- **Physical files:** if a real `robots.txt` or `sitemap.xml` file exists in the web root, it takes priority over the generated ones. Delete it, or keep it in sync.

## Decisions made

- **No blog yet.** The site has no articles, so there is no Article markup and no blog section. Add one when there is content worth publishing.
- **No location pages or Google Maps.** The business location is not in the website data, so no location pages were created. Enter the address in Customizer > SALU Contact; it then appears in the footer and in LocalBusiness markup.
- **Availability mapping.** In stock becomes InStock, Limited stock becomes LimitedAvailability, Available on order becomes BackOrder, and Currently unavailable becomes OutOfStock.
- **Prices.** Product offers use the discounted price when one is set, with the regular price as a ListPrice reference. Prices are shown on the site, not behind enquiry buttons.
- **Currency.** Offers use the site currency code (TZS by default). It must be a three-letter code.
- **Brand.** The Brand field is empty unless an administrator enters one. The business name is never used as a product brand.

## Not done (and why)

- **Image formats (WebP/AVIF).** Not converted automatically. Upload WebP files where possible, or add a conversion plugin.
- **Font loading and CSS/JS minification.** The site uses system fonts and small, separate files. Nothing was changed here.
- **Lighthouse and PageSpeed scores.** Not measured in this work. Run them on the live site after deploying.
- **Rich Results Test and Google Search Console.** These need the public address and your accounts, so they were not run.
- **Descriptive image file names.** Existing uploads keep their names. Rename new uploads before uploading them.

## Next steps for better rankings

1. Write a real "About" and "Contact" text with the business address, opening hours and service area. Search engines trust complete business details.
2. Add real product descriptions and specifications for each product. Thin products rank poorly.
3. Collect approved customer reviews. Ratings appear in search results once they exist.
4. Ask customers to name the products they bought in reviews, where that is natural.
5. Post one useful article a month, such as how to identify a spare part or how to order in bulk. Add a blog section when that starts.
6. Set up Google Business Profile with the same name, address and phone number as the website. Link the website from it.
7. Check Search Console each month for pages that are not indexed or have errors, and fix them.

## Keywords to target (starting list)

Base these on the products and services the site lists. Check the terms in Search Console and with real customers before relying on them.

- Commercial: "buy spare parts online", "request a quotation spare parts", "bulk electronics supply", "wholesale electronics components"
- Product-specific: use the names of the products on the site (for example, brake pads, bearings, filters, connectors, power modules)
- Service: "industrial spare parts sourcing", "automotive spare parts supplier", "business procurement services"
- Informational: "how to choose brake pads", "what is a power module", "how to order spare parts in bulk"
- Location: add only once the business location is confirmed.

Use each term once, naturally, in a page title or description. Do not repeat it.
