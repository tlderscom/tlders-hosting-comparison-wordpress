# TLDers Hosting Comparison

Compare hosting providers side by side in WordPress: comparison tables that highlight the best value in each row, an interactive picker with shareable links, and "X vs Y" head-to-heads with an automatic verdict.

**Requires:**
- [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.4.0 or newer**
- [TLDers Hosting Affiliates](https://github.com/tlderscom/tlders-hosting-affiliates-wordpress), whose providers are compared

**Requirements:** WordPress 6.5+, PHP 8.0+.

## Features
- **Comparison table:** rating, starting and renewal price, money-back guarantee, uptime guarantee, storage, free domain/SSL/migration, hosting types, support, data centers, founded, headquarters and coupon. Choose the rows in **TLDers → Comparison**. Rows where no provider has data are left out automatically.
- **Best value highlighted:** the lowest price, longest guarantee, highest rating and so on are marked "Best". Prices are only compared when every provider uses the same currency and billing period, and no winner is shown for ties or missing data.
- **Interactive picker:** visitors choose up to 4 hosts. The table updates instantly, and the URL (`?compare=a,b`) can be shared and opens with the same selection.
- **X vs Y:** a plain-language verdict, for example "BudgetBox is cheaper to start, by $1.50/mo." or "Only FastHost includes a free domain.", followed by the table. Good for SEO comparison pages.
- **Mobile friendly:** the first column stays in place while the table scrolls sideways on small screens. Affiliate buttons get `rel="sponsored"`.

## Shortcodes
| Example | Shows |
|---|---|
| `[tlders_compare hosts="bluehost,hostinger,siteground"]` | A fixed comparison (provider slugs or IDs) |
| `[tlders_compare hosts="a,b" rows="price_from,price_renewal,money_back_days"]` | Only these rows |
| `[tlders_compare_tool]` | The interactive picker (`hosts="a,b"` preselects, `slots="4"`) |
| `[tlders_versus a="bluehost" b="hostinger"]` | Head-to-head with a verdict |

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Generated "X vs Y" pages:** pick providers and get a draft or published head-to-head page for every pair, without duplicates.
- **Custom comparison rows:** define your own yes/no, number or text rows; each becomes a field on every provider.
- **Comparison report:** the providers and pairs visitors compare most in the picker.

**Hooks** (version 0.2.0):
- `tlders_compare_used` runs with the providers compared in the picker.

## Your data
Deleting the plugin keeps its settings unless **Delete a TLDers plugin's data when the plugin is deleted** is ticked on the TLDers dashboard. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-hosting-comparison/` (the folder must be named `tlders-hosting-comparison`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
