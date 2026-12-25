=== Smarfle Customer Hub ===
Contributors: rathly
Tags: pay invoice, customer portal, maintenance plan, referral program, recurring payments
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pay your invoice, Customer login, Join our maintenance plan and Refer a friend buttons for your customers, from your Smarfle account.

== Description ==

Smarfle Customer Hub gives your customers four buttons on your website, all run by Smarfle:

For US home service and local businesses with a Smarfle account (14-day free trial, plans from $19 a month).

* **Pay your invoice**: the customer types the email or phone number you have on file, and Smarfle emails them a link to their invoices, where they pay by card or bank. The link goes only to the email you have on file, and nothing about the customer ever shows on your website, so nobody can look up someone else's invoices.
* **Customer login**: opens your Smarfle customer portal.
* **Join our maintenance plan**: your recurring services (for example a quarterly pest plan) with their prices. The customer picks one, types their name and email, and pays by card on a secure Stripe page through your own Stripe account. The plan shows on the customer in Smarfle.
* **Refer a friend**: the customer types the email or phone you have on file, and Smarfle emails them their personal referral link. Friends who book through it are credited to them in Smarfle.

Pick which buttons show in the block. A button whose part is not set up in Smarfle stays hidden (no plans, or the referral program off).

= Light on your site =

The buttons come from your weekly business info saved on your site: showing them makes no call to Smarfle. Only a customer's request does, one call each. About 3 KB of script and 2 KB of styles, only on pages with the block. No jQuery and no cookies. Your Smarfle key stays on your server, and visitors never talk to Smarfle directly.

= When your plan ends =

Pay your invoice, plans and referrals turn into a Call us button (and Email us, if you typed an email on the Smarfle page). Customer login keeps working.

== External services ==

This plugin connects your website to **Smarfle** (https://www.smarfle.com), the service business software that holds your customers, invoices, plans and referral program. It is needed for the buttons. Plan payments are handled by **Stripe** (https://stripe.com) through the business's own Stripe account connected in Smarfle.

What is sent, and when:

* **When you press Connect to Smarfle** (shared by all Smarfle plugins): you are sent to smarfle.com to sign in and approve the website. Smarfle receives your site's address and name, and gives the website a key (stored encrypted in your WordPress database, never shown to visitors). Addresses: https://www.smarfle.com/connect/wordpress and https://www.smarfle.com/api/plugin/v1/connect/token
* **Once a week** (and when you press Refresh now, at most once a day), shared by all Smarfle plugins: your business info, including your customer portal address, whether online payments and referrals are on, and your maintenance plans with prices. Sent: the key, the WordPress and PHP version and the installed Smarfle plugins. Address: https://www.smarfle.com/api/plugin/v1/site
* **When a customer asks for their invoice or referral link**: the email or phone number they typed. Smarfle answers only "done", never whether they are a customer. Address: https://www.smarfle.com/api/plugin/v1/customer-link
* **When a customer joins a plan**: the plan, their name, email and phone (if given), and the page address and title. Smarfle answers with the address of the business's Stripe Checkout page, and the customer's browser goes there to pay (https://checkout.stripe.com). Stripe Terms: https://stripe.com/legal/ssa. Stripe Privacy Policy: https://stripe.com/privacy. Address: https://www.smarfle.com/api/plugin/v1/plan
* **When a customer presses Customer login**: their browser opens your Smarfle customer portal (https://www.smarfle.com/p/your-business/login).
* **When you press Disconnect or delete the last Smarfle plugin**: Smarfle is told to stop the website's key. Address: https://www.smarfle.com/api/plugin/v1/disconnect

Smarfle Terms of Service: https://www.smarfle.com/terms
Smarfle Privacy Policy: https://www.smarfle.com/privacy

== Installation ==

1. Install from Plugins > Add New (search "Smarfle"), or upload the zip.
2. Activate, open the **Smarfle** menu and press **Connect to Smarfle** (skip this if another Smarfle plugin already connected the site).
3. Add the **Smarfle customer hub** block to a page.

== Frequently Asked Questions ==

= Can someone see another customer's invoices? =

No. The website never shows an invoice or a customer. Smarfle emails the link only to the email you have on file for that customer, and gives every visitor the same answer whether or not they are a customer.

= A customer has only a phone number on file. What happens? =

Smarfle has no email to send the link to, so nothing is sent. The answer on the page tells them to call you if no email arrives.

= Which services show as plans? =

Your recurring services set to show on your website, once Stripe payments are connected in Smarfle. A plan sign-up also lands in your Smarfle Inbox, so you can follow up even if the customer does not finish paying.

= Do I need a Smarfle account? =

Yes, your customers, invoices, plans and referrals live in Smarfle. The 14-day free trial works fully; plans start at $19 a month. Smarfle is for businesses in the United States.

== Screenshots ==

1. The four buttons.
2. Pay your invoice: the link goes to the email on file.
3. Choosing a maintenance plan.

== Changelog ==

= 1.0.0 =
* First release: Pay your invoice, Customer login, Join our maintenance plan and Refer a friend.
