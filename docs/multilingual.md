# Multilingual site: English, Kiswahili and French

Written for: the SALU DXBTZ team and developers who maintain the theme.

## Languages and addresses

| Code | Language   | Locale  | Flag |
|------|------------|---------|------|
| en   | English (default) | en_US | GB |
| sw   | Kiswahili  | sw_TZ   | TZ |
| fr   | Français   | fr_FR   | FR |

- Every public page lives under a language prefix: `/en/`, `/sw/`, `/fr/`.
- A bare address such as `/customer-views/` redirects to the visitor's language. The choice comes from the `salu_lang` cookie (one year). First visitors without a cookie get English.
- The switcher keeps the visitor on the same page in the other language.
- Form posts (reviews, ratings, quote requests) keep the visitor's language for their messages and redirects.
- The WordPress console is not prefixed. Each administrator picks a console language in the sidebar; this is saved per user.

## What is translated

1. **Interface text** (menus, buttons, form messages, console, JavaScript messages): `languages/src/sw.txt` and `languages/src/fr.txt`. Each line is `English|||translation`; a literal `\n` is a line break. Rebuild the compiled files after editing:

   ```
   php languages/build-mo.php
   ```

   This writes `salu-dxbtz-sw_TZ.mo/.po` and `salu-dxbtz-fr_FR.mo/.po`.

2. **Website text** (home, About, Services, Contact and other editable text): admin console, **Website Translations**. Each field has a Kiswahili and a French box. An empty box shows the English text. A progress line shows how many of the fields are done.

3. **Products**: in the product form, the **Translations** card holds the Kiswahili and French name, short description, description, specifications and key features. A product without a translated name shows English.

Brand name, company name, model numbers and prices are not translated. Prices stay in TZS and use the same format in all languages.

## Fallback rules

- Website text: translation, then English, then the theme default.
- Products without a translation show English, and their Kiswahili and French pages are marked `noindex` with a canonical link to the English page, so search engines do not index unfinished copies.

## SEO

- Each page has its own canonical address per language.
- `hreflang` links for en, sw and fr, plus `x-default` (English).
- `og:locale` and `og:locale:alternate` are set per page.
- The sitemap lists every language version with alternate links.
- Structured data uses the page language (`inLanguage`).

## Known limits

- WordPress core screens (for example Media and Plugins) stay in English unless WordPress language packs are installed.
- Month and day names from WordPress core stay in English.
- Page slugs remain in English (`/sw/customer-views/`).
- The Kiswahili and French texts were drafted by machine and should be checked by a native speaker before wide publication.
- Remaining English text is left only where it is the English source, for example test content seeded for demonstrations.

## Checking the translations

- Every address: `/en/`, `/sw/` and `/fr/` should return 200.
- Change a field in **Website Translations**, then load the matching language page to confirm it appears.
- Run `php languages/build-mo.php` after editing the `.txt` files, then reload the pages.
