=== ZenVida Concept ===
Contributors: zenvida
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Theme for ZenVida Foot & Body, Madrid. Built so that non-technical editors manage everything in wp-admin.

== Description ==

* Rituals: a simple form per ritual (prices, photos, category, show/hide), drag-and-drop order.
* Pages are built from ZenVida blocks: every text, button, photo and FAQ item is editable.
* Events (workshops, special weeks) and event popups with start and end dates.
* Site settings: contact details, opening hours (including closed days), booking card texts, promo bar, quiz, Google titles.
* Dashboard: a short "what do you want to change?" guide.

== Installation ==

1. Install WordPress, then Appearance → Themes → Add New → Upload Theme → zenvida-concept.zip → Activate.
2. On an empty WordPress the starter content installs by itself on the next admin page: 19 rituals with prices, all pages, policy pages, menus, settings and photos (downloaded into the media library). Sample events, journal posts and the sample popup arrive as drafts.
3. On a WordPress that already has content nothing is changed; an "Install starter content" button appears instead.
4. Site settings: check contact details and opening hours. Install an SMTP plugin so form emails arrive reliably.
5. Updates: new versions appear under Dashboard → Updates like any other theme update and install by themselves (Appearance → Themes → ZenVida Concept → "Disable auto-updates" to update by hand instead). An update only changes the theme files; rituals, pages, prices, photos and settings stay as they are.

== Changelog ==

= 1.47.0 =
* Popups: a photo of its own for the Spanish site. In the box "In Spanish" there is a new field "Photo for the Spanish site". Choose a photo there and Spanish visitors see it; English visitors see the photo at the top.
* Leave it empty and nothing changes: the photo at the top is shown in both languages.

= 1.46.0 =
* Popups: the Spanish button can go to its own page. In the box "In Spanish" there is a new field "Button goes to". Fill it in to send Spanish visitors to a different page than English visitors.
* Leave it empty and nothing changes: the button goes to the Spanish version of the English page by itself.

= 1.45.0 =
* Gift Cards page: an offer note under the amounts, for example "A 30% discount coupon will be applied automatically at checkout. You will pay €35." Write {pay} in the text and the price follows the amount the visitor picks.
* You manage it on the Gift Cards page: click the gift card builder and look in the panel on the right, under "Offer note under the amounts". There you set the text, the same text in Spanish, the discount in % and when the offer ends (Madrid time). After that moment the note disappears by itself.
* The text colour and the background colour of the note can be chosen in the same panel: the brand colours, two reds, a green, or any other colour.
* The note only informs the visitor. The discount itself is still set in Gift Up.

= 1.44.0 =
* Popups: Spanish next to the English. The popup screen has a new box "In Spanish" with the small line, the title, the text and the button text. Visitors on the Spanish site see these; a field left empty shows its English text.
* The screen warns when a popup has no Spanish yet, and a new button "Preview in Spanish" shows the saved popup on the Spanish site.
* Saving a popup or switching it on or off now empties the page cache, so the change shows straight away.

= 1.43.0 =
* Promo bar: a full colour picker. "Custom colour" opens the colour square with the colour line, the opacity line and the colour code box, for the bar and for the text. The three brand colours stay as quick choices.
* Promo bar: the bar can be a gradient (one colour that turns into another). Choose "Gradient", click a point to change its colour, and set the type (Linear or Radial) and the angle.
* The warning about text that is hard to read also counts opacity and every colour of a gradient.
* Event tickets: a refund made in Stripe itself now reaches the website. When all the money goes back, the booking becomes "Refunded in Stripe", its places are free again, a used discount code gets its use back and the guest receives the refund email. When only a part goes back, the booking and its places stay and the guest list shows the amount.
* To switch this on, add the event charge.refunded to the webhook in Stripe (Developers → Webhooks → your endpoint → the list of events). Refunds made with the Refund button of the guest list work as before.

= 1.42.0 =
* New: Site settings → Promo bar. The bar above the header now has its own screen with a list of every bar you make: last Christmas, next Easter, the everyday one. Switch a bar on or off, give it a first and a last day, and it starts and ends by itself. "Run it again" on a bar that has ended moves its days to the next year and switches it on, so nothing is typed twice. When two bars fit the same day, the one that started last is shown.
* New: each promo bar has its own bar colour and text colour: the three brand colours (Black, Ivory, Narvik) or any other colour. The screen shows the bar as you type and warns when the two colours are hard to read together.
* The bar that was in Site settings moves into the new list by itself and looks the same on the website.
* New: folders in the media library. Media → Library has a row of folders: add one, click it to see its files. Files uploaded while a folder is chosen go into that folder. To move files, click Bulk select, tick them and choose "Move to folder", or change the Folder box of one file. Every "choose a photo" window has a "Filter by folder" box. A folder is a label: files keep their address, and deleting a folder does not delete its files.

= 1.41.0 =
* New: Bookings (menu under Messages). When a guest finishes a booking in the booking widget, the website writes a line: guest, email and phone, ritual and length, appointment time, what was paid online, total. New lines carry a "New" label and a count in the menu; the Dashboard has a shortcut. The website only listens to what the widget tells the page: it asks the booking system nothing and the widget is not changed. The booking system stays the real record: bookings by phone or WhatsApp, changes and cancellations are not shown, and a line can be missing when the guest closed the page too early.
* Faster: photos. Photo addresses saved without "www" were not found in the media library, so phones downloaded the full file. They are found again: every photo is sent in a size that fits the screen, with its width and height.
* Faster: every photo in the media library gets a lighter WebP copy beside it, made in the background a few at a time. Pages offer the lighter copy; the original files are not touched.
* Faster: brand fonts start loading with the page, and the text keeps its place while they arrive.
* Faster: pages with the booking widget open the connection to the booking system early.
* Faster: after the page cache was emptied, the site opens its main pages itself, one at a time, so the next visitor gets the saved copy. Each night shortly after midnight (Madrid) the saved pages start fresh, so dates on the site are never old.
* The site's own small services (ticket codes, payment notices, bookings) are never kept by the page cache.

= 1.40.0 =
* New: Rituals → Most booked. One screen for every "Most booked" list: choose the rituals (place 1 to 6, or Automatic = the most popular ritual), and how many each list shows: the "What" box of the home page's booking card, the booking page on a phone, the body map on a computer and "What do you need today?" on a phone.
* New: the same screen decides what else the "What" box lists (the areas, "Help me choose") and which ritual the photo at the top of the Rituals page names as "Most booked".
* Until the screen is saved, every list shows what it showed before.
* Change: the "Featured ritual" field of the Rituals hero block is replaced by a note that points to the new screen.

= 1.39.0 =
* New: the panel tells you when the booking system has a service the website does not show yet. A box on the Dashboard and on the Rituals screens lists services with no ritual page and durations a ritual does not list.
* New: "Create a draft page" makes a draft ritual with the name, durations, prices and booking connection of that service. Nobody sees it until it is published. "Add N min to the ritual" adds a missing duration. "Not needed" hides a line; the service stays bookable in the booking widget.
* Fix: service names with a price in cents (e.g. "49.50€") are shown without the price in the panel.

= 1.38.0 =
* Change: every setting is now on the screen it belongs to, in one place only. Nothing on the website changes and every saved value is kept.
* Change: the Packs menu is called Offers. It holds the packs, the seasonal specials and a new Giveaway box (last day to enter, Mailchimp tag, thank-you text).
* New: Site settings → Newsletter holds the Mailchimp connection (moved from Events → Ticket settings) and the Journal's signup text.
* New: Events → Events page holds the title, intro and Google texts of the list of all events.
* Change: the thank-you text after a job application is on the Jobs screen.
* Change: the Siesta Club places counter is in the block "The first forty" on the Siesta Club page ("Siesta Club plans" on the older layout). The numbers typed in Site settings move there once.
* Change: the rating and rating count typed by hand are on Site settings → Google reviews, as the numbers shown while Google is not connected.
* Change: the home page's Google title and description are set only in the "Google search" box of the home page (the texts from Site settings move there once if the box is empty). A ritual with an empty box keeps "name + in Madrid Centro" by itself.
* Site settings ends with a list of where each moved setting is now.

= 1.37.0 =
* Change: the dark bar at the top of every page is managed in one place, Site settings → Promo bar. It has a title in bold (optional), a text, a last day (optional: the bar shows "Until 31 December" and goes away by itself after that day) and a link. The tick "Also show it in the dark bar" under Packs → Seasonal specials is gone; a special that was showing in the bar is moved to Site settings once, so the bar on the site stays as it is.
* New: the last day of the bar is also checked in the visitor's browser, so a page kept by a page cache drops the bar on time.
* New: saving Site settings, Packs, Seasonal specials, Jobs, button texts or prices asks the host's page cache (LiteSpeed Cache) to forget its pages, so the change shows at once.

= 1.36.25 =
* Fix: three of the old site's events were not shown, because the site already held an empty, switched-off record for each of them from the guest list import. Those records are now filled with the old site's text, end time, price and photo and switched on; their guests and ticket settings stay as they are. Each event date has one event, at its old address name. Events that already have a description are not touched.
* Fix: an old event or journal address is no longer matched to a photo that happens to carry the same name.
* Change: the Events page lists up to 24 past events (was 9).

= 1.36.24 =
* New: the eight events of the old site are added once, word for word, in English and Spanish: The Soul of Flamenco (five dates), New Moon in Sagittarius and How Do We Digest What Life Brings Us? (two dates). Finished ones show under "Past events". Each event holds its English and its Spanish description as two groups; visitors see the one for their language. Their photos are copied into the media library in the background, one at a time. Events that already exist are not touched.
* New: 295 addresses of the old site that do not exist here are sent for good (301) to the page that holds the same content now, old event addresses to the event's own page. The table is inc/data/old-addresses.json. It is only looked at when an address is not found; ad and campaign tags in the address travel along.

= 1.36.23 =
* Change: eight policy and terms pages now hold the old site's own English and Spanish texts, word for word, in place of the wording this theme first shipped with: Privacy Policy, Cookies Policy, Website Terms of Use, Code of Conduct, Reservations Policy, Spa Rules & Customer Information, Referral Rewards terms and Win a Year of Massages terms. Their titles are the old site's titles. The previous version of each page is kept under Revisions in the page editor.

= 1.36.22 =
* New: four Terms & Conditions pages from the old site, at their old addresses: Black Friday, the Christmas gift card promotion, the Give Away draw and the Siesta Club membership. Each page holds the English and the Spanish text as two groups ("English version" and "Spanish version" in the editor's list view); visitors see the one for their language. Pages that already exist are not touched.
* New: the old Spanish addresses of the Black Friday, Christmas promotion and Year of Massages terms now lead to the Spanish version of those pages.

= 1.36.21 =
* New: the footer has a "Cookie settings" link next to the policy links. It reopens the cookie choices, so visitors can change or withdraw their consent at any time. With the link in place Cookiebot's round button no longer shows; on phones it sat on top of the WhatsApp button in the bottom bar. Without Cookiebot the link is not shown.
* Fix: on the booking page, a tap on a "Most booked" ritual now moves the screen to the booking widget.

= 1.36.20 =
* New: the bar at the bottom of phone screens has three buttons: a small WhatsApp button, "Prices" and "Book now". "Book now" opens the booking page from every page. The bar is there from the start of each page, and the round green WhatsApp button no longer shows on phones on pages with the bar.
* New: "Prices" opens the full price list: every ritual with its lengths and prices. A tap on a ritual opens its booking card. Any link to #prices opens the same list.
* New: on phones the booking page shows the three most booked rituals above the booking widget. A tap chooses that ritual in the widget.
* New: Rituals → edit a ritual → "Extra words in short lists". They show in brackets after the name in the "Most booked" lists and the price list, for example "Swedish Massage (for Relaxing)". The ritual's own page keeps its name.
* Fix: a "Book" link to a ritual now always opens the page on the booking card. On a slow connection the page could stay at the top.

= 1.36.19 =
* Fix: Google Tag Manager now always loads, also when a visitor declines cookies, as on the old site. Cookiebot's automatic blocking no longer holds it back; Analytics, Ads and the other tags inside it follow the visitor's choice through Google Consent Mode.

= 1.36.18 =
* New: Site settings → "Tracking & search engines". Meta (Facebook) Pixel ID: counts page views for Facebook and Instagram ads and only starts after a visitor accepts marketing cookies in Cookiebot. Google Search Console code and Bing Webmaster code: paste the code or the whole meta tag and the site stays verified.
* Change: the Google Tag Manager ID field moved from "Online booking" to the new section.

= 1.36.17 =
* Fix: Import contacts now understands a ticked newsletter box of a form ("Checked") as subscribed, also for Spanish forms. An answer that is not a clear yes or no ("Unchecked", "Never subscribed") is kept as it is under "From the import". "Unsubscribed" in a file always wins and a later form file does not undo it.
* Change: the Contacts list shows the date alone in "Added"; clearer result lines after an import.

= 1.36.16 =
* New: Contacts. The people list of the business inside WordPress: search, open, change, delete, download as CSV. "Import contacts" takes the contact list of the old website or the submissions of one of its forms; a person who is already there is not added twice. Editors and administrators only.
* New: Events → Import guests. A guest list exported on the old website becomes bookings of an event, so the people show under Guests with their ticket, what they paid and whether they were checked in. No emails, no payments; a file can be loaded twice.

= 1.36.15 =
* Events page with no events: the "Nothing planned right now" texts are now also in Spanish.
* Removed the Memberships design demo (/?zv_demo=memberships); the chosen design is the Memberships page itself.

= 1.36.14 =
* Offers & Packs: the search title reads "Massage Packs in Madrid | ZenVida" (Spanish: "Bonos de masaje en Madrid | ZenVida"), now that the membership has its own page. A title the team already changed is left alone.

= 1.36.13 =
* Holiday Prices (card on the Offers page and the bar at the top): the text now also says "Rituals reduced 15-25% off regular prices (discount already applied)." A special whose text the team already changed is left alone.

= 1.36.12 =
* Seasonal specials: a special can also show in the dark bar at the top of every page, with its title, text, last day and button ("Holiday Prices · Same massage, now for less. · Until 31 December"). Tick "Also show it in the dark bar" under Packs → Seasonal specials. The bar goes with its card: hidden, deleted or past its last day means no bar. "Holiday Prices" starts with it ticked. On phones the bar shows the title, the last day and the button.

= 1.36.11 =
* Header menu: every label stays on one line. On narrower desktop screens the menu gets a little tighter (text from 14.5 to 13.5 px) so the spacing between items is always equal; if a menu still does not fit, the menu button takes over.
* Main menu labels: "About us" reads "About" and "Memberships" reads "Membership" (Spanish: "Sobre nosotros", "Membresía"). Changed once on a site that has them.
* Home photo: the headline "Relax. Recover. Revive." stands on one line, left aligned (it still breaks by itself on phones). On desktop the booking bar and its three notes now sit inside the photo.
* Home texts: "Walk in, or book online in under a minute." and, under the booking bar, "Confirm ritual online with a deposit" in place of "€25 deposit, rest after your ritual". These are the starting texts; a text the team already changed on the page stays.
* Home headings: the body map section reads "Body Map: Where do you feel it today?" in one sentence (the small "Body map" label above it is gone) and "Or choose by area" reads "Choose by area". Changed once on a site where they still read as at the start.
* The link beside a section heading ("See all rituals with prices", "All events", "All stories") is a little larger: 18 px, was 16.
* Section head with a button (home "Signature rituals", Work with us): the button stands beside the heading and the intro sentence runs the full width below it, on one line on desktop. On a dark section the button ("Full menu") is white with dark text.
* Home "Why ZenVida": the text in the small box on the photo ("3 min from Puerta del Sol…") stays inside the box.
* Membership price is €58 a month on the home page and the Offers page (was €55), also in the Offers search description.
* Ritual pages: the street name is no longer in the intro under the title. The labels read "Solo, or groups up to 8" (was "groups via our team") and a new label "Book online / Walk in" follows it. The new label can be changed or emptied in Site settings, Booking card on ritual pages.
* Twelve rituals get the photo they have on the current site instead of sharing their area's photo: Reflexology, Swedish, Deep Tissue, Thai, Sports, Lomi Lomi, Lymphatic Drainage, Combined, Pregnancy, Classic Facial, Kobido and Ritual Levante. On a live site the photos are copied into the media library one by one while someone uses wp-admin; a ritual whose photo you already changed keeps yours.
* Ritual pages now carry the full description from the current zenvida.es: an "About this massage" section first, and the ritual's questions (what it is, benefits, how often) at the top of the page's questions. 17 rituals plus Ritual Levante ("About this ritual"), in English and Spanish, copied as they are. They are ordinary blocks: edit or remove them like any other text.
* Foot Massage is no longer on the site (it is an in-store promotion): its page is a draft (publish it again to bring it back), the promo bar that advertised it is switched off, and the boxes on the Reflexology and Deluxe Reflexology pages that pointed to it are gone. The promo bar no longer shows when its text is empty.
* Card texts in Sara's wording for Deluxe Reflexology, Reflexology, Full Body Reset, Thai Massage, Lymphatic Drainage, Energy Balance, Kobido and Classic Facial (changed where the card still had the old text).
* Couples Massage is now called Couples Retreat (page title, cards, lists and our texts); the page keeps its address and its search title, and the Spanish name stays "Masaje para parejas". The intro ends with what the 120-minute option includes and what the 60-minute option is.
* Ritual Levante: its own photo and its description from the current site.
* Membership page: the Barefoot, Gold, Platinum and All buttons sit under "What members get" (All is last), and the line that counted the benefits is gone. The table heading is "Which membership is for you?". In the header menu, "Refer a Friend" opens under Membership.
* Offers & Packs page: memberships are no longer on it (the section, its shortcut and its question), since they have their own page; links that pointed there now open the Membership page. New line under the title, the shortcuts are on the left under it, and the small headings "Packs", "Massage specials" and "Loyalty card" are larger. The packs heading is "Come back for less".
* Offers & Packs page: the three classic packs under the packs are replaced by massage specials, "Popular combinations, just for you": Back to Rhythm, Deep Relief Ritual and Zen Balance, one card each with its time, price, regular price and what is included, and a button to WhatsApp. Edit them under ZenVida → Packs → Massage specials: each one has a text above its list, the list (a name and a description on one line, with a | between them) and a text under it. Replaced only where the three classic packs were still as we set them.
* Header menu: Packs, Massage Specials and Loyalty Card open under Offers & Packs and go to that part of the page.
* New: seasonal specials at the top of the Offers page, for things that run for a while (holiday prices, a competition). Each is a card with a title, a text, a last day and a button. A card is on the site while it is switched on and its last day has not passed; with no card to show, the section and its shortcut are not on the page. It starts with "Holiday Prices" (until 31 December) and "Win a Year of Massages" (until 30 January). Edit them under ZenVida → Packs → Seasonal specials.
* New page "Win a Year of Massages" with the text of the current site, an entry form (first and last name, email, WhatsApp, post code, lives in Madrid, consent) and its terms page. An entry is saved under Messages as "Giveaway entry", emailed like the other forms, and added to Mailchimp with the newsletter tag and the tag "Win a Year of Massages". One entry per email. The form closes by itself after the last day to enter (ZenVida → Settings: last day, Mailchimp tag and thank-you text).
* Small screens: on 320 px phones the membership plan names, the job badge, the booking box head and long Spanish titles stay inside the page; the Spanish ritual filters go on two lines between 1101 and 1239 px; the membership terms heading fits on narrow laptops.
* New: Messages → Import giveaway entries. Takes the export file (CSV) of the entries collected on the old website and saves each one as a giveaway entry with its own date, so the list is whole and nobody enters twice. No emails are sent and Mailchimp is not touched. The file is read and not kept.
* Journal: a "Subscribe" button and a short intro under the heading (text under Site settings → Journal: text above the Subscribe button). The button goes to the signup form at the bottom of the page.
* Journal list and posts: the signup form now asks for full name, email, WhatsApp, the language of the newsletter and how they heard about ZenVida, with a box to accept the terms and the privacy policy. The email goes to Mailchimp with the name and the chosen language; every signup is also kept under Messages with the WhatsApp number and the answer. The home page keeps its short form.

= 1.36.10 =
* Prices inside texts follow the prices: a text can hold a price code, for example "60 minutes for {price swedish-massage 60}", and the website shows the current price there. Codes: {price ritual minutes}, {price ritual} (its lowest price), {price-from category}, {price-from} (lowest of all rituals).
* The prices in the starter texts became codes by themselves: ritual intros, highlights, comparison boxes, the home page tiles, the promo bar, Google titles and descriptions. A price typed as a number stays as typed.
* Spanish: a text with a new price keeps its translation, with the new number.
* Rituals → Change prices: "Prices inside texts" explains the codes, lists all of them to copy and warns about a code that matches no price. The ritual form shows the ritual's own codes.
* Translations: changing the English promo bar text keeps its price code.
* Not included: the neck and shoulders add-on, deposit amounts, pack and membership prices.

= 1.36.9 =
* Prices follow the booking system: a ritual duration that is connected to a service in ZenVida's booking system takes its price from it. The site reads the booking system every hour, so a new price shows on the website within the hour (ritual page, rituals list, home page, search engine data, English and Spanish).
* Rituals → Change prices: a new box shows how many prices follow the booking system, when it was last checked, a "Check now" button and the list of prices it changed. A note on the Rituals screen tells the team when prices changed.
* Ritual form: prices that come from the booking system are read-only and marked "From the booking system". The bulk price tool changes only the prices typed in the panel.
* If the booking system does not answer, prices stay as they are and the menu read earlier is kept.
* Site settings → Online booking: "Prices from the booking system" switches this on or off (on by default).
* Not included: prices written inside a text (a page text, a Google title, the promo bar) are not changed.

= 1.36.8 =
* Map links: every Google Maps link on the site (Get directions, the address in the footer and on the contact and About pages, Open in Maps on events, Directions in the ticket email, search engine data) now opens the ZenVida business listing, not the street address.
* Contact page: "Google Maps" and "Open the route" still open the route, now with the ZenVida listing as the destination.
* Sites already set up switch to the new link by themselves. A link the team changed under Site settings is left as it is.
* Site settings: the "Google Maps link" field now says what to paste there.

= 1.36.7 =
* Home page on phones: less empty space above the hero text (56 px in place of 120 px), so the text sits higher and more of the booking box shows on the first screen. Desktop is unchanged.

= 1.36.6 =
* Home page on phones: the body map is replaced by a short text version. Eight need buttons (Tired feet, Stress & sleep, Back & neck…) open the Rituals page with that need already chosen, followed by the three most booked rituals as slim rows. The section is about half as long. Desktop and tablet keep the body map.
* Home page on phones: the "Or start from how you feel" row further down is hidden, because it repeated the same buttons.
* Rituals page: when it opens with a need chosen, the chosen button is scrolled into view (on a phone it could sit off screen).
* The new texts are in English and Spanish and can be changed under Translations, group "Body map".

= 1.36.5 =
* Tickets: a cancelled event now says so everywhere (event page, cards, lists, search data). No price, no places, no booking button.
* Tickets: the invoice of a Spanish booking prints the event name again (a code tag was printed over the price).
* Tickets, details step: a mistake no longer empties the form, and the message names the field (first name, email, phone with at least 6 digits, terms). The form is also still filled in when a guest comes back from the payment page.
* Tickets: one booking cannot be paid twice. Pressing Pay again closes the earlier payment page. If a second payment still arrives, it is refunded by itself and the guest and the team get an email.
* Tickets: two confirmations that arrive together (Stripe's message and the guest's return, or two guests after the last place) are handled one after the other, so tickets are emailed once and places are counted right.
* Tickets: a payment that arrives just after an event was cancelled is refunded by itself. Cancelling an event also closes the payment pages of guests who were in the middle of booking.
* Event codes: "Most uses" also holds when two guests use the code at the same moment.
* Events: the extra question can have a Spanish version (event editor). A free booking shows "Free with the code …" instead of "Paid with Code …".
* Pages: when a page gets a new address, the old one sends visitors to the new one, and menu and page links follow. The old Gift Cards address (/gift-cards/) works again.
* Rituals, phone: the "Price list" view fits the screen (name and prices on the left, Book on the right).
* Spanish: the quick booking list on the home page shows ritual names, prices and group titles in Spanish.
* Photos: the two photos still loaded from Wix (About, Offers) now come from the media library.

= 1.36.4 =
* The newsletter form now really signs people up. Emails go to your Mailchimp audience with the tag "Respiro Homepage", so your welcome email in Mailchimp is sent by itself.
* The newsletter form is now also on the Journal page and under every Journal post. It uses the texts of the form on the home page, so you edit them in one place.
* If Mailchimp is not connected or does not answer, the signup is kept under Messages and emailed to you, so nobody is lost. People who choose WhatsApp are kept under Messages too.
* Event guests who tick "Email me about new events" now get a Mailchimp tag with the event name and date, for example "New Moon circle 1/3/27, 7:00 PM".
* Events → Ticket settings → Mailchimp shows whether Mailchimp is connected, and lets you change the tag for newsletter signups.

= 1.36.3 =
* Event tickets: a place is now taken only when the guest has paid. Before, choosing tickets kept the places for 30 minutes, so an event could show "Fully booked" although nobody had paid.
* If someone else pays for the last places first, the guest sees a message before paying and pays nothing.
* If two guests pay for the last places at the same moment, the later payment is refunded by itself. The guest gets an email and the team gets a note.
* The payment step now says "Your tickets are confirmed when you pay" with the time left to finish.

= 1.36.2 =
* "Visit us" card: the phone number now starts a call, the email opens a new message and the address opens Google Maps. The big address on the Contact page and the phone number on the Siesta Club page are links too.
* Journal: the "Book" buttons in the Ritual Levante and Thai massage posts went to a Fresha page that no longer exists. They now open the booking card of the ritual. Posts already on your site are fixed by the update.

= 1.36.1 =
* Offers page in Spanish: "Comprar este bono" now opens the Spanish pack in Mindbody, with the whole purchase page in Spanish. Before, it opened the English pack.
* Packs menu: each pack has a second link for the Spanish page, already filled in for the eight packs. Left empty, the Spanish page uses the English link.

= 1.36.0 =
* Offers page: the classic packs (Express, Zen Balance and Zen Starter) are back in their table, "Come back for less", under the photo cards and just above the Loyalty card.
* Packs menu: new "Classic packs" part with one switch to show or hide the table, a switch for each pack, and boxes for the price and the old price. "Save %" is worked out for you. Press Edit to change the texts, the button and its link.
* The hidden Express card moved to the classic packs, and the answer to "Can I use a pack for any ritual?" now fits both kinds of packs.

= 1.35.0 =
* Offers page: the packs are now photo cards, four on each page, with 1 and 2 underneath. The eight packs sold in Mindbody are in place, and "Buy this pack" opens the right one.
* New "Packs" menu in wp-admin: change a price in the list, add, hide, reorder or delete a pack, and see the card while you edit it. "Save" only shows when a pack really costs less than single visits.
* The old Express, Zen Balance and Zen Starter packs on the Offers page are replaced by themselves after the update, together with the questions about packs, the pack card on the home page and the Google description. Texts you changed yourself stay as they are. Express is kept in Packs, hidden.
* Everything new is also in Spanish: open Translations and click "Install Spanish translations" after the update.

= 1.34.1 =
* Memberships: the photos on the three cards always have the same height, whatever the shape of the photo, so names and prices line up.

= 1.34.0 =
* New page: Memberships, at /member-ship/. Barefoot Club, Siesta Club Gold and Siesta Club Platinum side by side, with their benefits (filter by club), a comparison table, questions and a closing invitation. The page is made by itself on the first visit after the update.
* Everything on it can be edited under Pages > Memberships: click a text to change it; prices, lists, photos and links are on the right.
* The "Contact us" buttons open WhatsApp with a message that already names the club.
* Questions block: an optional short text under the title. Closing invitation block: write "whatsapp" as a button link to open a chat.
* Spanish texts for the page are included (click "Install Spanish translations" after the update).

= 1.33.1 =
* Design demo: /?zv_demo=memberships now opens on design D, made from the parts the team picked: the three cards (B), the benefits with a filter (C), the comparison table (A), then questions and contact. A, B and C are still in the switcher.

= 1.33.0 =
* Events can sell tickets on the website. In the event editor, "Price and booking" now asks: "Sell tickets on the website" or "Just a button" (WhatsApp or a link, as before). Existing events keep their button.
* Tickets: one or more ticket types per event (name, price with IVA, places, when sales close), IVA per event (21 %, 10 % or none), the most tickets in one order, and what we ask guests (phone or WhatsApp, a name on each ticket, one extra question).
* The event page shows a ticket card: number of tickets, places left, discount code, total with IVA, and "Fully booked" with a waiting list when it is full. Guests then fill in their details (places are held for 30 minutes), pay on Stripe's secure page (card, Apple Pay, Google Pay) and come back to a confirmation with a QR code per ticket.
* Emails in the language the guest booked in: tickets with QR codes and the invoice (factura simplificada, PDF), a reminder before the event, refunds, and a short "new booking" note to the team.
* Events → Guests: who is coming, check-in switches (or scan the QR code with a phone), resend tickets, refund, download CSV, email all guests, add a guest, the waiting list, and "Cancel this event" (refunds and emails everyone).
* Events → Event codes: € off, % off or free ticket codes, for all events or one, with a partner name, a most-uses limit and an end date.
* Events → Ticket settings: Stripe keys and webhook, invoice details (company name, NIF, address), team email, cancellation text, Mailchimp (guests who tick "Email me about new events" are added and tagged with the event).
* Event cards show the real price ("From €25") and "Fully booked" for events that sell tickets.

= 1.32.2 =
* Design demo: /?zv_demo=memberships shows the three Memberships page designs (A, B, C) with a switcher, to share with the team before one is built. Not linked from the site and sent as noindex.

= 1.32.1 =
* Offers & Packs: the gift card photo beside the questions keeps a normal size on tablets (it grew very tall between 900 and 1040 pixels wide).
* Offers & Packs: the page title is translated on the Spanish site ("Ofertas y bonos").

= 1.32.0 =
* Offers & Packs is shorter and easier to scan. On top: the page title, one line and shortcuts to Membership, Packs, Loyalty card and Questions.
* Membership is one card: a photo beside a dark panel, with a "Just me / For two" switch that shows one plan (and its photo) at a time.
* Packs are shown as one compact row each, the loyalty card as one low band, and the questions sit beside a small gift card box with a photo.
* The page moves to the new layout by itself once. Texts and prices stay as they were written. In the editor, "Pricing cards" has a new Look setting (cards, rows, or one photo card with a switch); the switch label and photo of each plan are set on the card itself. "Steps" can be a low band, and a "Callout" with a photo becomes a small card.

= 1.31.0 =
* Breadcrumbs on every page except the homepage, search and "page not found": a small "Home / … / this page" line under the header. It is built by itself from where the page sits (journal posts and categories under Journal, rituals under Rituals and their area, events under Events, sub-pages under their parent), so new pages, posts and rituals get theirs automatically. It follows the same trail Google is given. On phones a long last step is shortened with "…".
* Rituals and events use the same breadcrumb as the rest of the site (the old one on those pages is gone).

= 1.30.1 =
* Journal page: "Respiro Journal" is now the large title, with "Slow living in Madrid" as a smaller line under it.
* Journal posts show their date, for example "Wednesday Dec 16, 2026" (in Spanish "miércoles, 16 de diciembre de 2026"), on the cards and under the title of each post.

= 1.30.0 =
* New "Jobs" page in the left menu: choose "Yes, we are hiring" or "No, not right now", add, change, move or delete jobs in simple boxes, and press Save changes. Deleting can be undone until you save. The Work with us page and the list of roles in the application form update by themselves.
* The requirements line and the required tick box of the application form are also changed on the Jobs page.
* Updated sites: the jobs that were on the Work with us page are moved to the Jobs page once, by themselves. In the page editor, the jobs part now shows an "Open Jobs" button.

= 1.29.0 =
* Work with us: a "No open positions right now" notice above the roles, with the line "Fluent English and relevant professional qualifications are required for every role". While "We are hiring right now" is off (Job openings block, panel on the right) every role shows "Not hiring right now" and the apply links are hidden; switch it on when you hire again. The notice and the requirements line are editable in the same panel.
* Job application form: applicants must tick "I speak fluent English and hold the professional qualifications for the role I am applying for" before sending. The application shows it as confirmed. Change or remove the text in the form block's panel.
* Spanish texts for the new notice, the tick box and the "Not hiring right now" label (Install Spanish translations).

= 1.28.0 =
* Christmas snow: light snow falls over the top photo of the home page, every year from 1 December to 6 January. Switch it off under Site settings → Promo bar & header. Visitors who prefer less motion on their device do not see it.
* About us page at the old address (/about/): the story of the studio, the Alhambra and Córdoba inspiration, the space, guest reviews, opening hours and a closing invitation. Every part is a block you can edit under Pages → About us. Updated sites get the page once by themselves, with "About us" first under Customer info in the footer. Spanish texts are included (Install Spanish translations).

= 1.27.1 =
* Photos of rituals are described by the ritual's name, in the language of the page, instead of the same general text on every photo. Your own photo descriptions are kept.
* Spanish pages: the menu's arrow button is fully in Spanish for screen readers.

= 1.27.0 =
* New screen "Translations" in the menu on the left: every text of the site, English and Spanish side by side. Menu and footer, buttons and forms, pages, rituals, events and journal, with search, missing texts first and one Save button. Works for Editors too.
* Names of rituals, events and articles, menu names, the header button, the promo bar and the texts of buttons and forms can be changed there in English as well. The Spanish stays attached, and a new ritual name also changes in the booking lists and buttons.
* "Mark as reviewed" shows who checked a page and when.
* A new price no longer leaves an English text on the Spanish page: the words around the number are taken from the existing translation.
* Photo descriptions of rituals are in Spanish on the Spanish pages, and a few last texts got their Spanish. Click "Install Spanish translations" after the update.

= 1.26.0 =
* Gift Cards: visitors can pay online on the page. They choose an amount, write the card, and the Gift Up checkout opens with everything filled in (delivery by email or print, quantity, card payment). Switch it on with the Gift Up ID under Site settings → Contact form & gift cards; without it the request form stays.
* The checkout opens in the language of the page and reports the same events to Tag Manager as the old site (zv_gc_add_to_cart, zv_gc_begin_checkout, zv_gc_payment).
* With Gift Up on, gift cards are for an amount, and our starter texts about ritual cards change to match. Click "Install Spanish translations" after the update.

= 1.25.2 =
* Home page: a new section under the guest reviews with the logos of the newspapers that wrote about ZenVida and a link to the Press page. The logos come from the articles under Press. Added once to an existing home page. Click "Install Spanish translations" after the update.
* Brand fonts: titles in Riccione and text in Averta PE, as in the Brand Guidelines. Upload the files once under Site settings → Brand fonts; until then the site keeps the current fonts. The block editor uses them too.
* Riccione has no italic, so highlighted words in titles are upright.
* Contact page on phones and tablets: the directions steps no longer squeeze into four narrow columns.
* Ritual cards: the price and "Book now" line uses the full width of the card.

= 1.25.1 =
* Press page: articles from Elle and Condé Nast Traveler, with their logos. They are added once by themselves, unless an article with the same link is there already.

= 1.25.0 =
* New Press page (/press/) in English and Spanish, with a link in the footer: articles about ZenVida as cards with the newspaper's logo, a line from an article and an invitation to book.
* New "Press" menu in the admin: add an article with the newspaper, logo, photo, date, summary and link. The newest two to six are large cards, the rest a list, sorted by date. A switch shows or hides each one, and a newspaper used before brings its logo along.
* Each article's link can be no-follow (the default), sponsored or a normal link.
* An existing site gets the page, its first two articles and the footer link once, on the first visit after the update.

= 1.24.0 =
* Gift Cards page in the new design: the visitor's words appear on a real ZenVida card and envelope while they type, with amounts from €50 to €300 and the things people ask about beside the form.
* New "Photo carousel" block with nine photos of the studio and the massages on the Gift Cards page. It works in any section of any page: add, change, reorder or remove photos in the editor.
* An existing Gift Cards page is updated once. Texts, questions and sections you changed yourself stay as they are, and the old version stays under Revisions. The photos are copied into the media library in the background.
* FAQ block: the title can sit beside the questions.
* Spanish site: the card preview no longer goes blank while typing, what visitors write on the card is no longer passed to the translation plugin, and the list of rituals is in Spanish.

= 1.23.2 =
* Gift cards are valid for 6 months (was 12) everywhere: Gift Cards page and its Google description, the Couples Massage page, the Christmas gift card event and the gift card popup, in English and Spanish. Existing sites are updated once; packs and Siesta Club plans are not changed. Click "Install Spanish translations" after the update.

= 1.23.1 =
* Spanish: "Space Rental" in the main menu is now "Alquiler". Click "Install Spanish translations" after the update.

= 1.23.0 =
* New page: Space Rental (/space-rental-centro-madrid/, the same address as on the current site), in English and Spanish. Photo header, key facts, four ways to use the space with photos, and a quote form with event type, date and number of people. Requests arrive under Messages, marked "Space rental". Added once to existing sites, with a link in the footer under "Group appointments". The photos are copied into the media library in the background.
* New blocks for any page: Facts bar, Title beside text, Uses with photos, Quote request. The contact form block can also ask for a date and number of people.

= 1.22.0 =
* Prices now match ZenVida's booking system (the booking widget), e.g. Reflexology €30, Deluxe Reflexology €50, Swedish €70 / €100, Deep Tissue, Thai and Sports €85 / €120, Couples €185 / €240, Ritual Levante €70. Updated once on existing sites: ritual prices that were still the old ones, and the price sentences in page texts, intros, Google titles and descriptions, home tiles and FAQs, in English and Spanish. Foot Massage, packs and events keep their prices.
* Deposit rule as in the booking system: €45 for services from €80 (was €90), €25 below; also in the FAQ and the Reservations Policy.

= 1.21.3 =
* Booking widget: the step bar no longer gets large empty gaps (the theme's section spacing was applied inside the widget).

= 1.21.2 =
* Ritual pages use the ritual's name as their heading again (e.g. "Deep Tissue Massage"); "in Madrid" stays in the Google title. Headings filled in by 1.21.0 are cleared, a heading you typed yourself is kept. The "Page heading" field stays for exceptions.
* The ritual name in the heading is translated on the Spanish pages again.

= 1.21.1 =
* Spanish page headings for Offers, Gift Cards, Contact, Group Appointments, Refer a Friend and Work with us (they stayed in English).
* Couples Massage is "Masaje para parejas" everywhere in Spanish, including its heading, Google title and description. Spanish texts you changed yourself are kept.
* A site named "Demo" is renamed "ZenVida" (the logo's alt text reads the site name).

= 1.21.0 =
* Full pages for Thai, Couples, Swedish, Deep Tissue, Reflexology, Deluxe Reflexology and Foot Massage, in English and Spanish: what happens, who it suits, a comparison, what to know before booking with a health note, and questions about that ritual. Rituals you edited keep their text; a notice offers "Use the new text".
* "Page heading" field on rituals, for a heading people search for (e.g. "Thai Massage in Madrid").
* The price shows on the page for rituals with one length, also with the booking widget.
* New "Text and list" block. Gentler wording on some ritual cards, area texts and the reflexology foot map, with no health promises.

= 1.20.0 =
* Google title and description for every page, ritual, area, event and journal post, in English and Spanish. They are stored in Rank Math's own fields, so Rank Math shows and keeps them once installed. Texts someone already typed are never replaced.
* A "Google search: title & description" box under the editor and on the area screen, with a character counter (title up to 60, description 150 to 160).
* Rituals and Events page titles and descriptions in Appearance → ZenVida settings → Google.

= 1.19.0 =
* No duplicate rituals pages for Google: the "how you feel" chips, "For two", "Rituals for travellers" and "Help me choose" now link to /rituals/#feet, #two, #quiz… instead of /rituals/?need=… addresses. Links already saved in pages are updated automatically.
* A canonical address on the rituals, area, events and journal pages (until an SEO plugin such as Rank Math takes over), in English and Spanish.

= 1.18.0 =
* Ritual pages: one reviews section. The page's own Guest reviews section now shows the reviews about that ritual, instead of a second section appearing below it.
* Cleaner, more meaningful HTML for search engines and AI assistants: every page has exactly one h1 (pages without a hero get the page name as a hidden h1); heading levels no longer skip (footer column titles, event and journal cards, the quiz question); reviews are marked up as quotations with author, source and date; sections without a title are plain blocks; inline styles moved to the stylesheet.
* The homepage title reads "Relax. Recover. Revive." with its spaces.

= 1.17.0 =
* Dropdown menus: items placed under another item in Appearance → Menus (main menu) now open from a small arrow, on hover or with the keyboard on desktop, and under their parent in the phone menu.
* Phone menu: the Book now button text is centred.

= 1.16.0 =
* Siesta Club page, new editorial layout: a full-width photo cover, a large opening statement, Gold and Platinum as magazine spreads with prices set in large type, a details table, a full-width photo, "the first forty" perks, the terms in brief, the FAQ and a "Reserve a place" section with the calculator. Works on phones; Spanish on /es/.
* The page switches to the new layout by itself on update. If the page was edited by hand, it is kept as it is and the new layout is added as a draft page ("Siesta Club, new layout").
* Every section is its own block, editable from the block sidebar; the calculator takes its prices from the Gold and Platinum blocks.

= 1.15.0 =
* New Siesta Club page (/siesta-club/), added automatically and linked in the footer Offers menu: the founding membership with Gold and Platinum plans (6 or 12 months), member benefits, Founding Member perks, how it works, ways to pay, key dates, FAQ, and a "Reserve your place" calculator that shows what is paid today and sends the choice on WhatsApp. In Spanish on /es/.
* Every text, price and list is editable in the page's blocks; prices live in the plans block only. Places left: Appearance → ZenVida settings → Siesta Club.
* The old address /membership now leads to the Siesta Club page.

= 1.14.0 =
* Structured data for Google and AI search on every page, written by the theme from your content: the studio (address, opening hours, phone, WhatsApp, price range, Google rating and the Google reviews shown on the page), breadcrumbs, the rituals as services with their prices, the full price list, packs and memberships, the gift card, events, journal posts and every FAQ. In Spanish on /es/.
* Rank Math (or Yoast) keeps titles, descriptions, Open Graph and the sitemap; its own schema is switched off so Google sees one consistent set. Rituals and events that are switched off stay out of the Rank Math sitemap.
* Site settings → Contact: new "Map coordinates" and "Social profiles" fields for Google.

= 1.13.0 =
* Ritual pages: the Google rating under the ritual name ("4.9 · 600+ Google reviews"), linking to a new reviews section just before the FAQ.
* The section shows the Google reviews that mention the ritual ("What guests say about Reflexology"), with the matching words in bold. With fewer than two such reviews it shows the newest reviews ("What guests say about ZenVida"). Sliding cards, as on the homepage. In Spanish on /es/.

= 1.12.0 =
* New theme versions now arrive within the hour: the theme checks for updates every hour (WordPress itself only checks twice a day) and installs a new version by itself when automatic updates are on.
* Dashboard → Updates always shows the newest version, without waiting.

= 1.11.0 =
* Reviews slide sideways: the newest 10 Google reviews (3 to 20, set in the Reviews block), three at a time on desktop, two on tablets and one on phones, with arrows and swipe. The next card peeks in on phones.
* Cards stay the same height; long reviews show 6 lines, the full text is on Google.

= 1.10.0 =
* Google reviews from ZenVida's own Business Profile. Site settings → Google reviews: paste the OAuth client from Google Cloud, connect the Google account that manages the profile, and choose which reviews to show (5 stars, 4 and 5 stars, or all; always with a written comment, newest first).
* The Reviews block shows the newest Google reviews with an "All reviews on Google" link. The rating and the number of reviews everywhere on the site come from Google ("4.9 from 450+ Google reviews"), in Spanish on /es/.
* Reviewers are shown as first name and last initial. On the Spanish site, reviews written in Spanish show in the guest's own words.
* Updated once a day, or with "Update now". Without a connection the reviews and numbers typed in the editor are shown, as before.

= 1.9.0 =
* ZenVida brand identity (Brand Guidelines, December 2025): the primary logo in the header (black) and footer (ivory), and the isotype as the browser and home-screen icon. A logo uploaded in Customize still takes priority.
* Brand colours only: Black #191919, Ivory #fffef8 and Narvik #e8e4da with their tints. Gold accents and coloured labels are now black, brand greys or Narvik.
* Brand storytelling icons for Sanctuary, Ritual and Culture on the homepage (also on existing sites), plus Herbal spring, Hands massage and Sun in the editor's icon list.
* The brand isotype as a light line texture behind cream sections (flat digital version, 4 KB).
* Ready for the brand fonts: with averta-pe-regular.woff2, averta-pe-semibold.woff2, averta-pe-bold.woff2 and riccione-regular.woff2 in wp-content/uploads/zenvida-fonts/ the site uses Averta PE for text and Riccione for titles.
* Phones: the round WhatsApp button no longer covers the booking widget's Continue button on the Rituals & Prices page.

= 1.8.0 =
* Online booking with ZenVida's own booking widget, the same one as on zenvida.es: live free times, client details and the card deposit. Ritual pages show it opened on that ritual, and the duration buttons switch it (for example 60 or 90 minutes).
* New "Rituals & Prices" page, at the same address as on Wix, with the full booking menu. The header "Book now" button goes there. A "Booking widget" block can be added to any page (full menu, one service, one category or group booking).
* Ritual details, section 5 "Online booking": choose the ritual's service in the booking system. It warns when a duration or a price does not match. Rituals without a service show a "Book on WhatsApp" card.
* Site settings, "Online booking": switch the widget on or off, Google Tag Manager ID (the widget reports bookings to Google Ads, Analytics and Meta), widget addresses.
* Sites updated from an earlier version: the rituals are connected and the page is added automatically.
* The booking system only answers requests from zenvida.es. On another address, such as a test domain, the widget can't load the menu until ZenVida's developer adds that address. The online demo keeps the prototype booking card for this reason.

= 1.7.0 =
* Updates from the dashboard: when a new version is published, Dashboard → Updates and Appearance → Themes show "Update available" with what is new, and one click installs it. Automatic updates are switched on, so new versions also install by themselves within about 12 hours.
* An update only replaces the theme files. Rituals, pages, prices, photos, messages and settings are not changed.

= 1.6.0 =
* Floating WhatsApp button in the bottom-right corner, like on the current website. Site settings → Contact: switch it on or off and set the first message that is already typed for the visitor (in Spanish on /es/).
* On phones it moves above the "Book" bar, or steps aside where that bar already has WhatsApp. Hidden while an offer popup is open, and on ritual pages next to the booking card (which has its own "Ask on WhatsApp").

= 1.5.0 =
* Spanish version with the free TranslatePress plugin: the whole site at /es/, English stays the main language. EN / ES switch in the header goes to the same page in the other language.
* Ready-made Spanish for all starter content (inc/data/es.json, 1,900+ texts): pages, 19 rituals, policies, menus and the 18 journal posts (from the Spanish versions on zenvida.es). Loaded automatically, or with the "Install Spanish translations" button after installing TranslatePress. Texts the client already translated are never overwritten.
* Booking card, quiz, body map, opening hours, forms and WhatsApp messages in Spanish, with Spanish dates (inc/data/es-ui.json). Browser titles and descriptions translated too.
* Messages sent from the Spanish site are marked "Language: Spanish" in the inbox.
* Dashboard guide: "Change a Spanish text" opens TranslatePress's editor on the Spanish site.

= 1.4.0 =
* Journal: the 18 Respiro posts from zenvida.es are now part of the starter content (texts, photos, headings, lists, buttons, tables, questions), with their original dates and addresses. Links to old zenvida.es pages point to the matching new pages. The 3 sample posts are gone.
* Refer a friend: new page with a form (your details + your friend's), saved under Messages and emailed; its own terms page; link in the footer "Offers" menu. Thank-you text in Site settings.

= 1.3.0 =
* Keyboard and screen readers: quiz, popups and booking card work fully with the keyboard (arrow keys for durations, foot bath and days; focus kept on the chosen time; Esc closes and returns focus). Skip link, visible focus rings everywhere, mobile menu closes with Esc.
* Duplicate: copy a ritual, event or popup as a draft from the list (or from the ritual form).
* Rituals → Change prices: raise or lower prices for all rituals, one area or picked ones, by % or €, with rounding. Apply now or from a date (00:00 Madrid). Live preview, cancel scheduled changes, undo applied ones.

= 1.2.0 =
* How to find us merged into the Contact page (Getting here section, #find-us); I have a gift card page removed. Old addresses redirect.

= 1.1.0 =
* Body map block: tap an area of the body to see the rituals that help there ("Where it helps" per ritual).
* How to find us page: route steps with photos, Google / Apple Maps, copy address, show-to-taxi card.
* I have a gift card page: how to use it, book on WhatsApp, questions form with a gift card code field.

= 1.0.0 =
* Starter content on real installs: automatic on an empty WordPress, button otherwise; photos imported into the media library; demo mode off; samples as drafts.
* Fix: foot-bath list and quiz questions were emptied when content was saved from the admin.

= 0.9.0 =
* Work with us page: job cards and application form with private CV upload.
* Customer information and legal pages: Reservations Policy, Spa Rules, Code of Conduct, Terms of Use, Privacy and Cookies Policies, Group Appointments.
* Booking card follows the Reservations Policy: deposit EUR 25, or EUR 45 from EUR 90; groups arranged by reception.

= 0.8.0 =
* Offers & Packs and Gift Cards pages: pricing cards, gift card builder with live preview.
* Contact form; form messages and gift card requests saved under Messages and emailed.
* Responsive photos (srcset/sizes) and media-library alt text on every image.

= 0.7.0 =
* Closed days in opening hours, clearer hours validation.
* Works with Yoast SEO and the Classic Editor plugin; search and 404 pages.
* Security and robustness fixes from a full review.
