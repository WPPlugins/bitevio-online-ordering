=== bitevio Online Ordering ===
Contributors: brightnessit
Tags: restaurant, menu, online ordering, food ordering, takeaway
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your restaurant's menu, opening hours and an order button on your own site. Customers order without leaving it. 0% commission.

== Description ==

bitevio Online Ordering connects your WordPress site to your bitevio restaurant account. Paste your ordering link once, then add blocks, shortcodes or Elementor widgets to any page:

* **Restaurant menu** – categories, dishes, photos, prices, allergens and sold-out dishes, as a grid or a list, with the categories you choose.
* **Selected dishes** – a few dishes or one category, for example "Our pizzas" on your home page.
* **Order button** – a button anywhere in your content, optionally opening at one dish. Plus an optional floating "Order online" button on every page.
* **Opening hours** – your week, today highlighted, and "Open now, until 22:00" or "Closed, opens Tuesday 11:30".
* **Restaurant banner** – your cover photo, logo, name and whether you are open.
* **Guest links** – "Book a table", "Gift cards", "Allergens and nutrition" and "Choose your restaurant" (several locations), each shown only when you have switched it on in bitevio.
* **Menu in tabs** – one category at a time, with a row of category tabs (works with the keyboard; without JavaScript every category is shown).
* **One dish** – one dish, large, with its photo, price and an "Add to order" button: your special of the day.
* **Offer banner** – the offer that is running right now in bitevio, with its code and last day. With no offer running, visitors see nothing.
* **Stamp card** – your stamp card (how many stamps, the reward), shown only when it is switched on in bitevio.
* **Open or closed badge** – just "Open now, until 22:00" or "Closed, opens 11:30", for a header or a footer.

New in 2.7.0 (each a block, an Elementor widget and a shortcode, e.g. `[bitevio_category_products popular="yes"]`):

* **Category products** – one or more categories, or "Popular", as a grid or a list.
* **Dish slider** – dishes that slide sideways, with arrow buttons.
* **Featured dishes** – the dishes you marked as Featured in bitevio.
* **Deal of the day** – your deal with a countdown; the old price is the dish's real price. Hidden when no deal runs.
* **Category list** – tiles or chips; a click filters the Category products on the same page, or opens your menu at that category.
* **Dish search** – a search box that shows the matching dishes right under it.
* **Open now badge** – open or closed, worked out in the visitor's browser, so it is right on a cached page too.
* **Floating cart** – the guest's real basket (count and total), following them down the page.
* **Reviews** – real ratings only, shown when guests agreed to share them and from 5 ratings on. Nothing is ever made up.
* **App download buttons** – Google Play and App Store buttons, shown only when you typed your store links.

Every widget, old and new, has the same design controls in the block editor sidebar and in Elementor's Style tab: columns for computer, tablet and phone, space between cards, card background, text, price and button colours, button text, border, corner roundness, shadow, font ("theme default" first), text size and weight, photo shape, and show or hide photo, description, price, button and allergens. Set defaults for all widgets on the Look page ("Use my theme's colours" leaves colours to your theme). One setting per widget decides what a click on a dish does: open it in your main menu (scrolled to and highlighted), open the order popup with it, or open the bitevio ordering page.

Every block, shortcode and widget has a Style part: colour, text colour, corner roundness, font (the theme's or ours) and photo size. Empty means "as set in bitevio > Look and colours".

Clicking a dish opens ordering right at that dish, in a window on top of your page: the cart and checkout run there, and customers never leave your site. Orders arrive in your bitevio dashboard like every other order.

What your guests get in the ordering window (it comes from bitevio, so it is always the newest version, with nothing to update here):

* Menu with search, Delivery or Pickup switch, and a dish window that says what is still to choose.
* A basket that shows how much is missing for the minimum order or for free delivery.
* One-page checkout without an account: postcode, "Find address" and one tap fills street and town (the guest can always type the address instead).
* A live order page: accepted, cooking, on the way or ready.
* Optional, only when you switch it on in bitevio: "send this order by WhatsApp" to your restaurant's number.

Made to fit your site:

* The menu is real HTML on your page (not a frame), so search engines can read it, with schema.org Restaurant and Menu data.
* Uses your theme's fonts and spacing; choose a colour, corner roundness and button position. A bundled font is available if you prefer it.
* Works with the keyboard and screen readers, and on phones.
* No account to create here, no tax number to enter: just your ordering link.
* Elementor: the same items as widgets in the "bitevio online ordering" group, each with a Content and a Style tab (only when Elementor is installed).
* Settings in one place, page by page like WooCommerce: Look and colours (with your own colour, when white text on it stays readable), Menu, Order button, Checkout (start with pickup or delivery, the note box), Advanced (shortcodes, export and import). Every page has "Reset this page to recommended".
* A 3-step setup when you install it, then a checklist: menu on a page, order button on, delivery on, a photo on every dish.
* No tracking, no cookies, no ads, no "powered by" link.

The menu is fetched by your server and kept for a few minutes. If bitevio cannot be reached, your site keeps showing the last saved menu. Use "Refresh now" on the settings page after you change your menu.

== External services ==

This plugin connects to **bitevio**, the online ordering service by Brightness IT that you use to run your restaurant's ordering. It is needed to show your menu and to let customers order.

What is sent, when, and to where:

* **Your WordPress server fetches your public menu** from `https://bitevio.com/api/v1/restaurants/{your-restaurant}/menu` (or the bitevio address in the link you pasted): when you connect, when you click "Refresh now", and when the saved copy is older than about five minutes. This request contains no information about your visitors. The answer is your public menu (the same as your public ordering page), opening hours and status.
* **Your server copies your menu photos and logo** from bitevio into your site's uploads folder (`wp-content/uploads/webfymt/`), so visitors load them from your site, not from bitevio.
* **Visitors' browsers do not contact bitevio while they look at your pages.** The order button script is included in this plugin and loaded from your site.
* **Only when a visitor clicks to order**, the ordering page is loaded from bitevio in a window on top of your page. From then on, like any website, bitevio receives what the browser sends (such as the internet address), and the details the customer types to place the order (name, phone number, optional email and note) go to bitevio and your restaurant to prepare the order.

bitevio terms of use: https://bitevio.com/terms
bitevio privacy policy: https://bitevio.com/privacy

== Installation ==

1. In your WordPress admin, go to Plugins → Add New → Upload Plugin, choose `bitevio-online-ordering.zip` and click Install Now. (Download it from your bitevio dashboard: "Add to your website".)
2. Click Activate.
3. Open "bitevio Ordering" in the admin menu and paste your ordering link (bitevio dashboard → "Add to your website" → "Your ordering link"). Click Connect: you see your restaurant's name, logo and whether you are open.
4. Edit any page, click + and search for "bitevio" to add the menu, an order button, opening hours, the banner or the guest links. Or use the shortcodes below.

== Frequently Asked Questions ==

= Where do I get help? =

Email bitevio.help@gmail.com or WhatsApp +880 1713-833999 (Monday to Saturday). The help centre is at your bitevio address under /help.

= Which shortcodes are there? =

* `[webfymt_menu layout="grid" columns="3" photos="yes" descriptions="yes" categories="Pizza,Pasta"]`
* `[webfymt_dishes category="Pizza"]` or `[webfymt_dishes dishes="DISH-ID,DISH-ID"]`
* `[webfymt_order_button text="Order now" dish="DISH-ID" align="center"]`
* `[webfymt_hours title="yes"]`
* `[webfymt_banner button="yes"]`
* `[webfymt_links locations="yes" reserve="yes" gift="yes" allergens="yes" align="left"]` (only what you switched on in bitevio is shown)
* `[bitevio_category_tabs categories="Pizza,Pasta" layout="list"]` (menu in tabs)
* `[bitevio_dish dish="Margherita" text="Add to order" layout="side"]` (one dish; name or id)
* `[bitevio_offer offer="1" button="yes"]` (the offer running now; nothing when none)
* `[bitevio_stamp_card title="yes" button="yes"]` (only when the stamp card is on)
* `[bitevio_hours badge="yes"]` (only the open or closed badge)
* Every shortcode also takes `color` (tomato, ocean, forest, teal, plum or charcoal), `text_color` (like #1b1412), `radius` (0 to 24), `font` (theme or webfymt) and `photo_size` (small, medium, large or none).

Categories can be given by name or id.

Since version 2.4.0 every shortcode also has the new name: `[bitevio_menu]`, `[bitevio_dishes]`, `[bitevio_order_button]`, `[bitevio_hours]`, `[bitevio_banner]` and `[bitevio_links]`, with the same options. The `[webfymt_…]` names keep working.

= I changed my menu in bitevio. When does my site show it? =

Within about five minutes. Click "Refresh now" on the settings page to show it straight away. If your site uses a page cache plugin, also clear that cache.

= What happens if bitevio is down? =

Your pages keep showing the last saved menu. Ordering needs bitevio, so the order window only works again when bitevio is reachable.

= Do I need a bitevio account? =

Yes. bitevio has a free plan with 0% commission. Your ordering link is in your bitevio dashboard.

= Does the plugin set cookies or track visitors? =

No. See "External services" above for exactly what is sent and when.

= What happens when I delete the plugin? =

Its settings, the saved menu and the copied photos are removed. Deactivating keeps them.

== Screenshots ==

1. Your menu on your own page, with the order button, in the Twenty Twenty-Five theme.
2. Ordering opens on top of your page; the dish window shows the sizes and extras to choose.
3. Menu in tabs, one dish, the offer banner and the stamp card.
4. The widgets in Elementor, each with a Style tab.
5. Look and colours, with a live preview on a computer or a phone.
6. The setup: connect with your link or a 6-character code.
7. Home: your checklist and how your site is selling.
8. Checkout: start with pickup or delivery, and the note box.
9. The Category products widget: dishes from the categories you pick, in a grid.
10. The Dish slider widget, with arrows and swipe.

== Changelog ==

= 2.7.2 =
* Removed the "Your own CSS" box from Look and colours (WordPress.org does not allow it). Use Appearance > Customize > Additional CSS instead.
* The no-JavaScript menu rule moved into the stylesheet.

= 2.7.1 =
* bitevio now lives at bitevio.com: the default address, examples, terms and privacy links point there.
* The plugin is now called bitevio-online-ordering everywhere (folder, main file and text domain), ready for WordPress.org.

= 2.7.0 =
* Ten new widgets: Category products, Dish slider, Featured dishes, Deal of the day, Category list, Dish search, Open now badge, Floating cart, Reviews (real ratings only, shown when guests agreed and from 5 on) and App download buttons. Each is a block, an Elementor widget and a shortcode.
* Design controls on every widget (columns per screen size, gap, colours, border, shadow, font, photo shape, what to show), with defaults for all widgets on the Look page and a "Use my theme's colours" switch. Everything is CSS variables on one wrapper, no inline styles per card.
* What a click on a dish does, per widget: open it in your main menu, the order popup, or the bitevio ordering page.
* All widgets on a page read the one saved copy of your menu (one request to bitevio at most). Open now and the deal's countdown are worked out in the visitor's browser, so page caches never show an old state.
* Every new text in all the plugin's languages; right-to-left sites mirror the new widgets.

= 2.6.0 =
* The plugin's own screens, the block editor and the texts your guests see are now in Spanish, French, Italian, Portuguese (Portugal and Brazil), Dutch, Polish, Arabic, Swedish, Danish, Norwegian, Finnish, Icelandic, Czech, Slovak, Hungarian, Romanian, Bulgarian, Croatian, Serbian, Bosnian, Slovenian, Albanian, Macedonian, Lithuanian, Latvian, Estonian, Irish, Maltese, Turkish, Ukrainian and Luxembourgish too, with the words of the bitevio dashboard. They are used when your WordPress site is in one of these languages (WordPress 6.5 or newer).

= 2.5.7 =
* Arabic: the order button speaks Arabic, and on right-to-left sites the menu page mirrors itself (text starts on the right, arrows point the reading way).

= 2.5.6 =
* On phones the menu page centers its titles, short texts and the category row (the row starts at the edge when it does not fit).

= 2.5.5 =
* The order button speaks 24 more languages for your guests: Swedish, Danish, Norwegian, Finnish, Icelandic, Czech, Slovak, Hungarian, Romanian, Bulgarian, Croatian, Serbian, Bosnian, Slovenian, Albanian, Macedonian, Lithuanian, Latvian, Estonian, Irish, Maltese, Turkish, Ukrainian and Luxembourgish.

= 2.5.4 =
* The order button speaks Dutch and Polish too.

= 2.5.3 =
* The order button speaks French, Italian and Portuguese (Portugal and Brazil) too.

= 2.5.2 =
* Language: the choice lists every language your restaurant offers in bitevio, each in its own name (Español, Français ...), instead of a fixed English, German and Greek. "Same as this site" uses the site's language when the restaurant offers it, otherwise English.
* The order button speaks Spanish too.

= 2.5.1 =
* A new menu page: a big green (or tomato red) panel at the top with your logo, open or closed, a headline, "Order now" and a slowly turning plate; "Explore our menu" with a search field; category cards that stay at the top; food cards with the dish on a round plate. Choose the colour and your own headline in bitevio > Add to your website > Design.
* Categories are tabs: a click shows only that category, right there. The address follows the tab, so a link opens it and the browser's Back button goes to the previous one. Search looks through every category. The old long list is still a setting ("Category layout").
* "Your order" next to the categories (a bar at the bottom on phones) shows the real basket of the ordering window. "+" makes the dish fly into it and opens ordering at that dish.
* Full width: the menu page uses its own full-width page (no theme title or sidebar) and fits every screen from phones to very wide monitors. Blocks, shortcodes and Elementor widgets have a "Full width" choice.
* Opening hours, pickup or delivery and questions as three cards under the menu; new optional setting "Phone for guests' questions".
* The floating order button is not shown on a page that already has "Your order".
* Your connection, settings, blocks and widgets are kept. Install it over the old version.

= 2.5.0 =
* New blocks, shortcodes and Elementor widgets: Menu in tabs, One dish, Offer banner and Stamp card, plus an "only the open or closed badge" option for Opening hours.
* Every block, shortcode and widget has Style choices: colour, text colour, corner roundness, font and photo size (Elementor: a Style tab).
* New Checkout settings page: start the ordering window with pickup or delivery, and switch the note box off if you like. Prices are always shown with tax.
* Your own colour (only when white text on it stays easy to read), a gentle pulse for the order button, and "Reset this page to recommended" on every settings page. Tools is now called Advanced and lists every shortcode.
* After the setup, Home shows a checklist: menu on a page, order button on, delivery on, a photo on every dish.
* The block editor's settings are now in German and Greek too.
* Faster pages: the small pictures next to the banner use the small photo, and the browser picks the right size for the big one. When your theme already has the Poppins font, the plugin uses the theme's instead of loading its own.
* Your connection, settings, blocks and widgets are kept. Install it over the old version.

= 2.4.0 =
* New name: the plugin is now called bitevio Online Ordering, with the new bitevio logo in the admin menu and on the plugin's pages.
* New shortcode names: [bitevio_menu], [bitevio_dishes], [bitevio_order_button], [bitevio_hours], [bitevio_banner] and [bitevio_links]. The old [webfymt_…] shortcodes keep working, so you do not need to change any page.
* Nothing else changes: your connection, settings, blocks and widgets are kept. Install it over the old version.

= 2.3.2 =
* The bitevio red in the plugin's admin pages is a touch darker (#e03122), so white text on red buttons is easier to read. Nothing changes on your site's menu, which uses your own colour.

= 2.3.1 =
* Readme: describes the new ordering window your guests see (search, address finder, live order page, optional WhatsApp). No change to how the plugin works; your settings are kept.

= 2.3.0 =
* Search engines: the restaurant data on your menu page now also carries your description, kind of food, street, postcode, map position, table booking and pickup/delivery, as set in bitevio. It points to your ordering page on this site.
* When you choose "Keep my ordering page out of search engines" in bitevio, the plugin adds no restaurant data either.
* bitevio > Google shows the address of your ordering page to paste into bitevio, so search engines send guests to your website.
* For developers: the new `webfymt_schema` filter can change the restaurant data before it is printed.
* German and Greek texts for everything new.

= 2.2.0 =
* New "Guest links" block, shortcode `[webfymt_links]` and Elementor widget: "Book a table", "Gift cards", "Allergens and nutrition" and "Choose your restaurant" for restaurants with several locations. Each link only shows when it is switched on in your bitevio dashboard.
* Happy hours: while one is on, dishes show the lower price with the usual price crossed out and a small badge (for example "-20% · Happy hour"). It disappears by itself when the happy hour ends.
* Curbside pickup: when you offer it, the banner says "Curbside pickup – We bring it to your car".
* German and Greek texts for everything new.

= 2.1.0 =
* Offers: when your restaurant has an offer running in bitevio (for example 20% off, free delivery or a code), a yellow offer banner shows above your menu and a sticker on the banner picture. No offer: nothing is shown.
* The order bar is a small corner button on computers, and it fades away while a heading is behind it, so it never hides your headings.
* More room between the buttons and the pickup and delivery facts in the banner.

= 2.0.0 =
* New look for the whole plugin: a calm admin with a menu on the left, and a fresh menu on your website (round food photos, pill buttons, the Poppins font, included in the plugin).
* Connect in three steps with a 6-character code from your bitevio dashboard (the old ordering link still works).
* Home page in the admin: today's orders and sales, the last 7 days, your best sellers and where your menu shows.
* Website menu: a banner at the top with pickup and delivery times, round categories, "Most popular" cards, sold-out dishes, opening hours and delivery information.
* Live preview on every settings page, as a computer or as a phone.
* New order bar at the bottom of phones, and a new ordering popup.
* Dishes without a photo get a neat placeholder.
* German and Greek for every new text.

= 1.3.0 =
* Elementor widgets: menu, selected dishes, order button, opening hours and banner.
* Dish labels (vegetarian, vegan, gluten free, spicy...) shown on dishes.
* Lunch and other menus by time: a category outside its times is shown dimmed with "Available from 11:30".
* Opening hours: how customers can pay (cash, card at the counter, card at the door, online).

= 1.2.0 =
* New dashboard with tabs: Overview, Design, Menu display, Floating button, Ordering popup, Announcement bar, Pages, SEO, Tools and Help.
* Design: style presets, card and button styles, dark background, your own CSS.
* Menu display: category order, hidden categories, recommended dishes, photo size and shape, show or hide prices, allergens and sold-out dishes.
* Floating button: icon, size, distance from the corner, which pages and devices, hide while closed.
* Announcement bar at the top of every page (your text, or only while closed).
* Pages: create a Menu page and an Order page with one click.
* Tools: refresh, clear saved photos, export and import settings, diagnostics, reset.
* Help: setup wizard and questions and answers.

= 1.1.0 =
* German and Greek: the menu, opening hours and order button follow the site language (or the language you choose), with the restaurant's own menu translations.
* Greek letters use a matching font (Noto Sans, included).

= 1.0.2 =
* Sold-out dishes show the day they are back ("Sold out · back on …").

= 1.0.1 =
* Shows which extras options (for example "Large") are sold out under a dish.

= 1.0.0 =
* First version: settings page, menu, selected dishes, order button, floating button, opening hours and banner as blocks and shortcodes.

== Upgrade Notice ==

= 2.7.2 =
The "Your own CSS" box is gone: move such CSS to Appearance > Customize > Additional CSS.

= 2.7.1 =
Uses the new bitevio.com address. Install this version from WordPress.org or the bitevio dashboard; your settings are kept.

= 2.7.0 =
Ten new widgets and design controls on every widget. Your pages, settings and shortcodes keep working as before.

= 2.4.0 =
New name and logo (bitevio). Your settings, pages and shortcodes keep working without any change.

= 2.3.2 =
Better contrast in the plugin's admin pages. Your settings are kept.

= 2.3.1 =
Updated description only. Nothing changes on your site.

= 2.3.0 =
Better search engine data for your menu page. Your settings are kept.

= 2.2.0 =
Adds links for table booking, gift cards, the allergen guide and choosing a location, plus happy hour prices. Your settings are kept.

= 2.1.0 =
Shows your bitevio offers on your website, and a tidier order bar. Your settings are kept.

= 2.0.0 =
A completely new look for the admin and your website menu. Your settings are kept.

= 1.3.0 =
Elementor widgets, dish labels, menus by time and payment information. Your settings are kept.

= 1.2.0 =
New dashboard with many more options. Your current settings are kept.

= 1.0.0 =
First version.
