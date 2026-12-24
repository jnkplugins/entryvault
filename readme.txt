=== EntryVault – Form Entries, Submissions & Leads CRM ===
Contributors: suresh1986
Tags: form entries, contact form, crm, leads, csv export
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.31.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Kanban CRM for your form entries — a self-hosted alternative to Gravity Flow + GravityView, at honest flat pricing.

== Description ==

**Your form submissions are stranded in your inbox — or in a form plugin that was never meant to be a CRM.**

https://www.youtube.com/watch?v=n6VZ-bUDVZo

You collected the lead. Now what? To actually *work* those entries — move them through stages, assign them to a teammate, keep notes, reply — the usual answer is to bolt Gravity Flow ($99/year) onto GravityView ($99/year), roughly $198/year in add-ons on top of the form plugin you already bought, all tied to one form builder.

EntryVault takes a different path: it sits on top of the form plugins you already use and turns their submissions into one unified Kanban board — drag leads through stages, tag and assign them, keep notes, and reply from inside WordPress. Your data stays in your own database. No SaaS, no per-contact fees, no tracking.

It's built for agencies, freelancers, and small teams who outgrew "submissions live in your inbox" but don't want a heavyweight external CRM — and who'd rather pay a flat price than rent a pricing ladder.

= What you can do today (free version) =

* **Capture from 19 form builders**: Contact Form 7, WPForms (Lite included), Gravity Forms, Fluent Forms, Forminator, SureForms, Ninja Forms, Formidable Forms, WS Form, Everest Forms, Trinity Forms, Jetpack Forms, MetForm, Kadence Forms, Otter Forms, Spectra Forms, JetFormBuilder, MW WP Form and Elementor Pro forms. EntryVault notices which ones are active and only listens to those. No shortcode changes, no field re-mapping.
* **Work a Kanban board** — a drag-and-drop React board with a default Inbox pipeline (New / Contacted / Qualified / Won / Lost). Search thousands of entries and see what's new since you last looked.
* **Tag, note, and assign** — colour-coded tags, threaded notes with a full activity timeline, and owner assignment to any WordPress user.
* **Bulk actions** — assign an owner, add a tag, or archive/unarchive many submissions at once from the list screen.
* **Reply from the card** — send an email to a lead from inside their card, with the thread kept alongside the submission.
* **Dashboard reports** — submissions by stage, by source, daily volume, funnel conversion, time-in-stage, and a per-owner breakdown.
* **Unlimited entries** — no caps on how many submissions you store or manage.
* **Bring in your past entries** — on day one the board shows what your form plugin already holds ("Fluent Forms: 30 past entries") and brings them in with one click, with their original dates. Works with Gravity Forms, WPForms (Pro; WPForms Lite keeps no entries), Fluent Forms, Forminator, Formidable, Trinity Forms and Contact Form 7 messages saved by Flamingo through the form plugin's own API, and with SureForms, Ninja Forms, Everest Forms, MetForm and CFDB7 by reading their database directly (marked Experimental). Running it again never duplicates.
* **CSV import and export** — bring entries in from another tool, keeping their dates, and export your data any time and export your data any time. Re-importing the same file never creates duplicates.
* **Public submissions table** — the `[entryvault_table]` shortcode and a matching Gutenberg block, with columns configurable per page and access gated by capability or a per-pipeline token.
* **Health screen** — system status for database schema and environment, plus a JSON endpoint for monitoring.
* **Spam stays out**: entries your form plugin already marked as spam (Gravity Forms, Fluent Forms, Forminator, Formidable, Ninja Forms with Akismet, Everest Forms, WS Form, Jetpack) never reach your board. You can switch this off.
* **Privacy tools**: Tools > Export Personal Data and Erase Personal Data include EntryVault entries, found by email address.
* **AI assistants**: let Claude, Cursor or another MCP app search and read your entries from every form plugin (WordPress 6.9 or newer). Contact details are masked by default, files and passwords are never shown, and you can keep whole forms away from assistants.

= Get Pro =

EntryVault Pro is available today at https://jnkplugins.com/entryvault/ — not "coming soon". Pro adds the automation and scale a growing team needs:

* Automation engine — triggers (new submission, stage change, tag added, reply received) × actions (email, webhook, Mailchimp, MailerLite, set stage, assign owner), with AND/OR conditions.
* Email reply tracking over IMAP — replies are matched back to the right submission automatically from a connected mailbox.
* Integrations: Mailchimp, MailerLite, and signed webhooks that send the whole entry, so Zapier, Make or n8n can use it.
* Send each form to its own pipeline, and move entries between pipelines with an automation.
* Auto-delete entries after a number of days.
* Multiple pipelines with per-pipeline access control.
* Auto-tag rules (form → tag) and round-robin owner assignment.
* Public Kanban board block for the front end.
* AI assistants that work your inbox: move, tag, note, assign, approve and archive entries, and email people back, with every change shown first and undoable.

Pricing is flat and by site count (Solo / Studio / Agency) — every paid tier includes every Pro feature; the tiers differ only by how many sites you run and your support level. See https://jnkplugins.com/entryvault/pricing.php.

All Access gets you all three JnK plugins for less than buying them one by one: https://license.jnkplugins.com/bundles

= Why EntryVault instead of Gravity Flow + GravityView? =

The common way to turn Gravity Forms entries into a workflow is Gravity Flow (~$99/year) plus GravityView (~$99/year) — about $198/year, and tied to Gravity Forms specifically.

* EntryVault works with 19 form builders, not one.
* One flat price by site count, no renewal price hikes.
* Your data stays in your own WordPress database — no SaaS, no telemetry.
* Free tier is a complete single-site CRM; Pro is optional.

See the full feature comparison at https://jnkplugins.com/entryvault/features.php

== External services ==

EntryVault keeps your entries in your own WordPress database and sends them
nowhere.

The zip from jnkplugins.com checks our licence and update server on
jnkplugins.com (run by JnK Plugins). When its licence key is
activated (the free zip activates the key it comes with), and once a day after
that, it sends your site address, the licence key, the plugin name and version,
and your WordPress and PHP versions. Update checks, about twice a day, send the
licence key, site address, plugin name, installed version and update channel, so
WordPress can offer the update (opening the update's details sends the key, site
address and plugin name), and the update itself downloads from there.
The free zip comes with a licence key, and it is activated automatically the
first time WordPress loads its admin side (usually when an administrator first
opens the dashboard), so that data is sent then, without you entering a key.
Deactivating the licence key sends the key and site address. Deleting the plugin
sends the licence key and site address too, to free this site's seat. If you
deactivate the plugin and choose to send the short feedback form, your answer,
site address and licence key are sent too. No entries are sent. Terms:
https://jnkplugins.com/terms.php · Privacy: https://jnkplugins.com/privacy.php

== Installation ==

1. Download the free EntryVault zip from https://jnkplugins.com/entryvault/, then in your WordPress admin go to Plugins → Add New → Upload Plugin and upload it. Or unzip it and copy the `entryvault` folder to `/wp-content/plugins/`.
2. Activate **EntryVault**. Activation creates EntryVault's own tables and seeds a default Inbox pipeline.
3. Go to **EntryVault → Kanban** to see your board.
4. If your form plugin already holds entries, the board offers to bring them in. New submissions appear on the board within moments.
5. Drag cards between stages, add notes, assign owners, and reply — all from the board.

== Frequently Asked Questions ==

= Is this really free? =

Yes. The free version is a complete single-site CRM — capture, Kanban, tags, notes, owners, bulk actions, dashboard reports, email out, and CSV in/out — and it stays free. Pro is available at jnkplugins.com if you need automation, IMAP reply tracking, multiple pipelines, routing, scheduled exports or integrations. Bringing in your past entries is free.

= What happens if I stop renewing Pro? =

Your data is never touched. The free tier keeps working — you keep capturing entries, working the Kanban board, and exporting. Premium features switch off after a short grace period, so the plugin reverts to its free tier rather than soft-bricking. Renew any time to restore Pro.

= Which form plugins does EntryVault work with? =

19 form builders, out of the box: Contact Form 7, WPForms (Lite included), Gravity Forms, Fluent Forms, Forminator, SureForms, Ninja Forms, Formidable Forms, WS Form, Everest Forms, Trinity Forms, Jetpack Forms, MetForm, Kadence Forms, Otter Forms, Spectra Forms, JetFormBuilder, MW WP Form and Elementor Pro forms. EntryVault auto-detects which are active and only loads matching adapters, so there's no overhead for plugins you don't use.

= Do I need all of those plugins installed? =

No. EntryVault loads zero adapters by default and adds whichever ones detect their host plugin at runtime.

= I use Gravity Flow / GravityView. How do I migrate? =

Export your entries to CSV and import them into EntryVault. The importer previews the mapping, keeps each entry's date and never creates duplicates on re-import. Or skip the CSV: EntryVault > Past entries brings entries in straight from Gravity Forms and the other supported form plugins, free.

= Does EntryVault modify my form plugin's data? =

No. Submissions are copied into EntryVault's own tables (`wp_entryvault_submissions` and `wp_entryvault_submission_data`), so your original entries are untouched.

= Where does my data live? =

Everything stays in your own WordPress database. No SaaS, no telemetry, no external dashboards. The free zip from jnkplugins.com includes a small update client: it asks our license server on jnkplugins.com whether a newer EntryVault is out, sending your site address, the license key the zip came with and the installed version, so WordPress can offer the update. Your submissions are never sent anywhere by EntryVault. If you connect an AI assistant on the AI assistants screen, the assistant reads what you allow there (contact details masked by default), the same way you would on your board.

= Does it run on multisite? =

EntryVault is tested on single-site WordPress 6.2 through 7.0. Multisite is not officially supported yet.

= What happens to my data if I uninstall? =

Your data is kept by default. Deactivating or deleting the plugin leaves your submissions, tags, and notes in place. To wipe everything on delete, tick "Delete all EntryVault data when the plugin is deleted" under Settings → General → Data before deleting.

= Do you have other plugins that work with this? =

Yes — EntryVault is one of three JnK Plugins:

* [JnK Linkweave](https://jnkplugins.com/jnk-linkweave/?utm_source=wporg&utm_medium=readme&utm_campaign=listing) — server-side internal linking suggestions.
* [Trinity Forms](https://jnkplugins.com/trinity-forms/?utm_source=wporg&utm_medium=readme&utm_campaign=listing) — flat-priced form builder with Stripe.
* [EntryVault](https://jnkplugins.com/entryvault/?utm_source=wporg&utm_medium=readme&utm_campaign=listing) — Kanban CRM for form submissions.

All Access gets you all three for less than buying them one by one. See [the bundle pricing](https://license.jnkplugins.com/bundles?utm_source=wporg&utm_medium=readme&utm_campaign=listing).

= Where do I report bugs or request features? =

Use the contact page at https://jnkplugins.com/entryvault/, or Feedback & Support inside EntryVault.

== Screenshots ==

1. The board: entries from every form plugin you use, as cards you drag from stage to stage.
2. One entry: its stage, owner and tags, what the person sent, and a timeline of what happened.
3. Overview: what came in this week, what is waiting on you, and what changed lately.
4. Submissions: every entry in one list you can filter, change in bulk or export.
5. Import: bring in entries from a spreadsheet and match each column before anything is saved.
6. Show entries on your site as a table, with a shortcode or a block.
7. Pro: automations that tag, assign, move or email entries for you.

== Changelog ==

= 1.31.1 =
* Changed: people given access to only some boards no longer get an entry's reply token with its details.
* Docs: External services says that the key in the free zip is activated automatically the first time the admin side loads, and that deleting the plugin sends the key and site address to free the seat.

= 1.31.0 =
* Fixed: the public table API opened with a pipeline's access token alone now gives only the table's default columns and follows the pipeline's approval rule. It no longer returns any column you ask for (form fields included) or entries nobody has approved yet.
* Fixed: people given access to only some boards no longer get the team's email addresses from the owner list, or entry counts from other boards in the get-boards AI ability.
* Changed: people given access to only some boards can email only the addresses an entry came from. HTML email bodies keep only safe tags. Admins and EntryVault managers can still write to anyone.
* Docs: External services now says exactly what the daily license check and the update checks send.
* Fixed: AI assistants: a part of the sender's name written in capitals ("LOPEZ") is now masked too, like the title-case form. A part in lower case still stays, so ordinary words such as "photo" are not hidden.

= 1.30.0 =
* Changed: the get-report AI ability lists counts per form plugin under per_form_plugin (per_form still works).
* Fixed: a masked name at the end of a sentence no longer shows two full stops.

= 1.29.0 =
* New: a "Write a review" link under the plugin on the Plugins screen, when the store you got it from takes reviews.
* Changed: the store can switch off the optional question shown when you deactivate the plugin.

= 1.28.1 =
* Fixed: Plugin Check 2.x compatibility; tested with WordPress 7.2.
* Fixed: the optional feedback box shown when you deactivate now says that your license key, if you entered one, is sent with your answer. The readme already said so.

= 1.28.0 =
* Changed: Settings has a menu on the left, grouped into Basics, Automation, Connect, Public and Site, and shows one section at a time instead of a row of tabs. A "Find a setting" box filters the menu, and the screen remembers the section you were on.
* Changed: the page shortcodes moved from General to their own "Entries on a page" section, and "Delete all data when the plugin is deleted" sits in a red Danger zone row. On/off options are switches. Nothing about your saved settings changes.

= 1.27.2 =
* Changed: the readme links to the new product video.

= 1.27.1 =
* Fixed: on a phone, a table of entries on your site ([entryvault_table] or the Submissions Table block) was wider than the screen and the whole page zoomed out. Each entry is now a card with the column names beside the values, and the column headings stay as buttons to sort by.
* Fixed: on a phone, the board showed a whole stage of cards before the next stage. Each stage now scrolls its own cards, and a swipe moves one stage at a time.
* Fixed: on a phone, Submissions showed a cut-off "S" behind every star, the filters sat in uneven rows with two unlabelled date boxes, and the All / Unread / Starred / Archived / Spam links widened the page on small phones. The filters now sit in two even columns with From and To shown.
* Fixed: on a phone, the "Bring in entries" button on Past entries and the "Use as" choice on Import were past the right edge of the screen. Each row now stacks, with the button and the choice on screen.
* Fixed: on a phone, the list of what an AI assistant can use squeezed its text to one or two words a line, which made the AI assistants screen very long. Each item is now a block of its own.
* Fixed: on a phone, the section tabs at the top did not show the one you were on when it was past the right edge (Import, Health). The strip now scrolls to it.
* Fixed: on a phone, the Settings tabs were a sideways strip that hid most of them. They now wrap onto more rows, and each setting's heading no longer has a divider line that stops halfway.
* Fixed: on a phone, buttons and links on the board and in the entry panel (filter chips, star, Open, removing a tag, deleting a note) are bigger to tap.

= 1.27.0 =
* Fixed: the Overview counted entries in the Spam folder in "New in the last 7 days" and the total. Spam now stays out of every count, as the Spam folder says.
* Fixed: in Submissions, the unread dot pushed the entry's name onto a second line.
* Fixed: deleting the plugin while keeping its data (the default) left its scheduled jobs behind in WordPress's task list. They are now removed whether the data stays or goes.
* Fixed: on a phone, Submissions showed only a checkbox and a star on each row. The name now stays on screen, with the other details under "Show more details".
* Fixed: the Message column in Submissions showed the email address or the name whenever the message was short. It now shows the form's message field, and only falls back to the longest answer when the form has none.
* Fixed: opening a Submissions page past the last one said "No submissions yet". It now says there are none on this page and links back to the first page.
* Fixed: an entry you marked as spam in Trinity Forms after EntryVault had it was archived and still counted. With "Leave out entries your form plugin marked as spam" ticked it now goes to the Spam folder (out of the board, counts and exports), and "Not spam" in Trinity Forms brings it back. With the box unticked it keeps its Spam tag on the board but no longer shows on public tables and boards.
* Fixed: the Overview funnel could show more than 100% moving on (Qualified 200%). It now counts the entries that reached each stage or a later one, so the share is never above 100%, and a Reached column shows that number.
* Fixed: the Overview and the "EntryVault inbox" box on the WordPress Dashboard gave different numbers for today when an entry was archived. Both now count every entry received today except spam, archived ones included, and say "received today".
* Fixed: the Tags list showed the short name of a tag with emoji or non-Latin letters as percent codes (lead-%f0%9f...). It now shows it as you would read it.
* Fixed: CSV import reported a row with no email as "Invalid email:" with nothing after it, and listed blank lines as errors. It now says "The email is empty." for that row and skips blank lines quietly.
* Fixed: CSV import read a date like 01/10/2026 as January 10 without saying so. The import screen now says which order it will use (day first or month first), worked out from your file where it can, and lets you change it before you import.
* Fixed: one entry with a very long unbroken name stretched every card in its board column over the other columns, so a card dropped on one stage could land in the next, and made the Submissions table scroll sideways. Long names are now cut on the board and wrap in the table and the entry panel, and a card lands in the stage under the pointer.

= 1.26.1 =
* Changed: nothing changes in the free version. This release stops a Pro install with a free licence key from being replaced by the free version when it updates.

= 1.26.0 =
* Security: a file link on an entry only sends files from the uploads folder or Trinity Forms' private folder. Before, a Trinity Forms entry with a forged file path could make it send another file from the server to people who can see the pipeline. Please update.
* Security: reading Ninja Forms, Formidable and Otter Blocks data no longer creates PHP objects.
* Docs: the readme counts 19 form builders (JetFormBuilder and MW WP Form were added in 1.24.0).
* Fixed: on WordPress 6.4 to 6.9, a table filter address with a malformed field key (for example evx_ff) raised a PHP notice. The key is now checked quietly and left alone.
* Fixed: a drawn signature (from Trinity Forms and other builders) showed as a long run of letters in the entry panel, the print view and the Submissions table. It now shows as an image, and as "Signature (image)" in lists.

= 1.25.0 =
* Changed: nothing changes in the free version. This release adds Pro features (related entries on profile pages, and page templates that can be changed after they are made).

= 1.24.1 =
* Fixed: an entry opened in the same second it arrived said "in 1 second" in Submissions (the 1.23.0 fix missed that second). Anything within a minute either side of now reads "just now", never "in 1 second" or "12 seconds ago".

= 1.24.0 =
* New: WP-CLI commands. `wp entryvault export` (CSV, Excel or JSON; by pipeline, stage, date range, source, status, chosen columns; `--view` with a Pro saved view), `wp entryvault import <file>` (the CSV importer, with `--dry-run`), `wp entryvault backfill <source>` (past entries from the form plugin, every batch at once, no WP-Cron needed; `--dry-run` counts), and `wp entryvault sources|pipelines|stages|entries|views list` with `--format=table|csv|json|yaml|count|ids`.
* New: star entries and keep track of what has been read. Opening an entry marks it read for everyone on the site (a shared inbox). Unread entries are bold with a dot on the board and in Submissions, the admin menu shows the unread count, each pipeline and stage shows its own, and the board and Submissions filter by Unread or Starred. Bulk actions: Mark as read, Mark as unread, Star, Remove star. Entries already in the database count as read, as do past entries and CSV imports.
* New: file uploads open from the entry panel. Each upload is a link, images show a thumbnail. Works with WPForms, Gravity Forms (through its own download link), Fluent Forms, Formidable, Forminator, Ninja Forms, Contact Form 7 with CFDB7, Trinity Forms and the others that store a file URL. Files kept off the public web (Trinity Forms 2.9+, CFDB7 copies) are streamed only to someone who may view the entry's pipeline; the link never names the file on disk. The public table still shows file names only.
* New: visitor filters on the public table. Add filters="stage,tag,date" (and any field key the table shows as a column, e.g. filters="stage,city") to [entryvault_table], or tick them under Visitor filters on the block. Filters live in the URL, so a filtered view can be linked, and they only exist for what the table already shows: the tag list only holds tags of published entries. Existing tables look the same until you add filters.
* New: a Spam folder (Submissions > Spam). With "Leave out entries your form plugin marked as spam" unticked, flagged entries now wait there instead of landing on the board with a Spam tag; they keep the pipeline and stage they would have gone to and stay out of the board, counts, reports, exports, contacts and public views. "Not spam" (row link or bulk action) puts an entry on its board; "Move to spam" works from any view; delete one by one or Empty spam.
* New: export to CSV, Excel (.xlsx) or JSON from Submissions. The Export button opens a panel: pick the file type, tick the columns you want (fixed ones and every form field) and put them in order with the arrows. The file holds exactly what the list is filtering, across all pages; your choice is remembered for next time. CSV keeps the byte-order mark so Excel reads every language, and cells starting with = + - @ stay text.
* New: Past entries reads WS Form (Lite and Pro) through its own submit reader and Otter Blocks form submissions (grouped by the page the form is on; unpaid drafts left out). Both use the same entry ids as live capture, so nothing is copied twice. Kadence Blocks is listed with a note: its free version keeps no entries (Entries are a Kadence Blocks Pro feature), so only new submissions are captured.
* New: entries from JetFormBuilder and MW WP Form are captured too (with JetFormBuilder's field labels, and its record id when the form saves records). Beaver Builder Lite has no contact form module (it is in the paid Beaver Builder), and Bricks, Divi and FormLayer are paid or not public, so they are not covered.
* New: two more privacy and access tools for AI assistants. "Only entries with AI consent" (AI assistants screen) shows assistants only the entries of forms you mark as asking visitors for AI consent; every other form, new ones included, stays hidden. The person-data-get ability answers a data access request: every entry sent with one email address, with fields, notes and emails, under the same masking rules; forms kept from assistants are counted, not shown; deleting stays a human decision.
* New: an "EntryVault inbox" box on the WordPress Dashboard with unread entries, entries that came in today and open entries nobody owns (each a link to that list), the five newest entries and buttons to the board. It counts only the pipelines you can see. With Pro it also shows overdue follow-ups.
* Fixed: Contact Form 7 file uploads were saved as a long code (the hash CF7 5.4+ posts) instead of the file name. New entries keep the name of each uploaded file.
* Fixed: the Message column in Submissions showed a file name (or, for Contact Form 7, a long code) when the upload was longer than what the visitor wrote. It now shows the message, and the file name only when nothing else was sent.
* Fixed: Contact Form 7 uploads saved by CFDB7 1.3 or later did not open from the entry panel (CFDB7 changed how it names its copies). They now open as links and thumbnails.
* Fixed: Past entries from CFDB7 brought in a second copy of Contact Form 7 entries with a file upload that EntryVault had already captured live. Those are now recognised and skipped.
* Fixed: masking contact details for AI assistants changed ordinary words that match part of the sender's name ("Team photo" became "Team P." for a sender called Priya Photo). The sender's name is now masked only where it is written as a name: the full name in any case, a single part as a capitalised whole word (or a whole word in scripts without capitals, with Korean, Chinese and Japanese particles allowed). Emails and phone numbers are masked as before.

= 1.23.0 =
* New: the AI assistants screen has a "Guide for your assistant" download, a short file that tells Claude or another AI app how to use the EntryVault abilities safely: preview first, ask before changing anything, leave masked contact details alone.

= 1.22.0 =
* New: an AI assistants screen (EntryVault > More tools > AI assistants). Connect Claude Desktop, Claude Code, Cursor or another MCP app and ask it about your form entries, from every form plugin at once. It shows ready-to-paste settings, installs the free MCP Adapter plugin in one click, and lists every request an assistant made.
* New: reading entries is free. An assistant can search and open entries and read your boards and numbers. It stays off until you switch it on.
* New: privacy comes first. Emails, phone numbers, names and addresses are masked by default, also inside messages and notes; uploaded files, passwords, card numbers and signatures are never shown; forms you tick are kept from assistants entirely; and every entry an assistant opens gets a line in its history.
* New (Pro): assistants can work your inbox. Move entries between stages, tag them, add notes, assign an owner, approve or reject, and archive, and (behind a separate "Send emails" switch) email the person back. Each change is shown first and saved only when the assistant asks again, appears in the entry's history, and can be undone unless the entry was changed since. Emails cannot be undone.

= 1.21.0 =
* New: ticking "Delete all EntryVault data" asks you to confirm and shows what deleting the plugin will remove.
* Changed: deleting the plugin frees this site's licence seat, so you can use it on another site straight away. Your data stays unless you ticked the delete box; if you install the plugin again, enter your key again.
* Fixed: SureForms on Past entries shows how many entries each form has, and bringing them in reads only that form's entries. Before, it read every form's entries, trash included, under the form you picked.
* Fixed: messages after saving or checking something on the EntryVault screens (Settings, Tags, Health, Import, Past entries) come in your own language when it differs from the site's.
* Fixed: Forminator entries show the field names from the form (they were guessed from codes such as Textarea), and the visitor's IP address is no longer saved as a field.
* Fixed: the licence box answers in your language (a wrong key, Install Pro, deactivating), an unlimited licence shows Unlimited instead of a site limit of 0, and a free key is no longer told it switches on Pro.
* Fixed: View details on the Plugins screen is there right after you activate the plugin, and its tabs keep WordPress's order.
* Fixed: the question shown when you deactivate the plugin closes with Esc.
* Fixed: past Forminator entries were not found with current Forminator. They are now counted and brought in, and forms show their name instead of their slug.
* Fixed: the default pipeline and stage names show in your language even when they were created in another one (an Arabic install used in Spanish shows "Ganada", not "مكسوب"), and a table filtered by stage finds them in any language.
* Fixed: past SureForms entries show the field names from the form instead of garbled codes, and share columns with new entries in exports.
* Fixed: the Contact Form 7 sources on Past entries (saved by Flamingo or CFDB7) are named in your language.
* Fixed: deleting the plugin with "Delete all data on uninstall" ticked now removes everything it kept: the approvals table, pipeline links, past-entries progress, licence state, per-user settings, scheduled tasks and the EntryVault capability on user roles.
* Changed: tested with WordPress 7.1, and the installation steps say where to download the free zip and how to upload it.
* Fixed: entries brought in from Past entries no longer get the NEW badge on the board.
* Fixed: card ages never use a one-letter unit (Arabic minutes and hours, Spanish hours and days are spelled out).
* Fixed: with Contact Form 7 alone (no Flamingo or CFDB7), Past entries and the board say that it keeps no entries, as for WPForms Lite.
* Fixed: the problem report for CFDB7 shows its version instead of "unknown".

= 1.20.2 =
* Fixed: View details on a free install shows the full description, changelog and FAQ, with the video, instead of raw text.

= 1.20.1 =
* Changed: View details on the Plugins screen shows the plugin's banner, icons and screenshots, loaded from our server.

= 1.20.0 =
* Fixed: the licence box shows its status, update channel and dates in your site language.
* New: Arabic translation (review pending).
* Fixed: the default pipeline and its stages (Inbox, New, Contacted, Qualified, Won, Lost), timeline events and "Unassigned" stayed in English on translated sites. New sites get them in the site language; existing default names are shown translated.
* Fixed: Fluent Forms and WPForms cards are titled with the visitor's name, and Fluent's own hidden fields no longer show as answers.
* Fixed: search on the board and lists finds Persian ی/ک written as ي/ك, Turkish ı/İ in any case, words with or without the Persian ZWNJ, and text pasted from a Mac.
* Fixed: on Thai and Persian sites the board showed Buddhist and Solar Hijri years. Dates use the Gregorian calendar in your language.
* New: bringing in past entries is free. On day one the board says what your form plugin already holds ("Fluent Forms: 30 past entries") and brings them in with one click, with their original dates.
* New: form plugins without a public way to read their entries (SureForms, Ninja Forms, Everest Forms, MetForm, CFDB7) are read from their database, marked Experimental, checked first, with a "Report a problem" button.
* New: CSV import can use a Date column, so imported entries keep their own dates. The results link to the board.
* Fixed: importing a newer export of the same form duplicated every row.
* Fixed: the same entry brought in by CSV and from its form plugin landed twice.
* Fixed: past Fluent Forms entries could not be read on Fluent Forms 6.2.
* New: after activation the Plugins screen says "EntryVault is ready. Start here", once, with a link to the board. No redirect.
* New: Formidable past entries are read through Formidable's own API, so they are no longer Experimental.
* Fixed: the board's "Past entries found" box counted entries already on the board, for example after a CSV import of the same entries.
* Fixed: with Trinity Forms, entries Trinity imported from another form plugin (Fluent Forms, WPForms, Gravity Forms and others) are no longer offered or brought in a second time when the original is already on the board, in either order.
* Fixed: on a site in a language EntryVault is not translated into, times said "2 minutes ago" with "ago" left in English. Card ages no longer use one-letter units that could be misread (Turkish "41d" meant minutes).

= 1.19.0 =
* New: Hindi translation.
* Fixed: the Dashboard and Health screens are now translated.
* Fixed: the licence box is now translated.

= 1.18.1 =
* Fixed: an empty board now points to the pipelines that hold your cards instead of saying nothing has arrived yet.
* Fixed: card ages (12m, 3h, 2d) now follow your WordPress language.

= 1.18.0 =
* Fixed: CSV exports now open in Excel with Korean, Japanese and emoji intact.
* Fixed: the REST CSV export keeps non-Latin field values readable in the fields_json column.
* Fixed: admin screens no longer scroll sideways in Arabic and Hebrew.
* Fixed: dates on the board use your WordPress language and read in the right order in Arabic and Hebrew.
* Fixed: the card stage stripe, the timeline line and other side details now sit on the correct side in right-to-left languages.

= 1.17.0 =
* Changed: a card now stays as a backup when its Trinity Forms entry is deleted. To delete it with the entry, tick "Delete a card when its entry is deleted in Trinity Forms" in Settings. Privacy erase requests still clear EntryVault.
* Changed: times are now stored in UTC and shown in the time zone set in Settings > General. Existing cards are converted once, the first time an admin page opens after the update. Do not go back to an older version afterwards, as it would show the times shifted.
* Fixed: a new Trinity Forms entry could land on an old kept card when Trinity reused the entry number.
* Fixed: a card you deleted came back when its Trinity Forms entry was restored from the trash.
* Fixed: cards from Gravity Forms looked hours older than they were.
* Fixed: "Show more" skipped a card after you dragged one into the column, and searching "jose" did not find "José".
* Fixed: pages of the Submissions list could repeat or skip entries sent in the same second.

= 1.16.0 =
* Fixed: the board showed only the newest 50 cards per stage, and its count and search covered only those. Columns show the real total with "Show more", and search covers every entry.
* Fixed: card ages were shifted by the site's time zone ("just now" for an entry from the morning).
* Fixed: Export CSV included only the newest 200 entries. It includes all of them.
* Fixed: Trinity Forms spam never reached EntryVault, even with spam kept. Spam now follows your setting and is tagged "Spam", the board says how many entries were left out with a link to review them, and an entry restored in Trinity Forms comes onto the board.
* Changed: what happens to an entry in Trinity Forms now happens to its card. An edit updates the card, spam or trash archives it, a restore brings it back, and deleting the entry (by hand, by retention or by a privacy erase request) deletes the card with its notes. The filter entryvault_delete_with_source_entry turns the delete off.
* Fixed: an email that failed to send was shown as sent. It now shows "Not sent" with the reason.
* Fixed: emails went out with "&amp;" in the sender name, and the next email sent in the same request reused the EntryVault email's Message-ID.

= 1.15.1 =
* Fixed: the new Site Health and database-table messages showed in English on Spanish and Korean sites.

= 1.15.0 =
* New: Tools > Site Health checks that EntryVault's database tables exist. If the database refused one, it says which, with the database's own error, and EntryVault's screens show the same notice.

= 1.14.3 =
* Fixed: "Update now" could fail with "Download link expired" when clicked a while after WordPress last checked for updates. The plugin now fetches a fresh download link right before the update starts.

= 1.14.2 =
* Fixed: "Check again" on Dashboard > Updates now finds a new version straight away. Before, a release could stay hidden for up to 12 hours unless you used "Check for updates now" in the License card.

= 1.14.1 =
* Changed: the readme says plainly what the free zip's update check sends and where, with current prices, and how to install from the jnkplugins.com zip. No code changes.

= 1.14.0 =
* New: bought Pro? Paste your Pro license key in Settings, under License, and click "Install Pro now". Pro is installed over this version for you, the same way WordPress applies an update, and everything you set up stays. Downloading and uploading the Pro zip still works.
* Changed: the upgrade page points to that box first.

= 1.13.0 =
* Changed: the License card looks and works the same in every JnK plugin. In the free version it shows your free license, which keeps the plugin updated, and links to your account if you bought Pro.
* Changed: the upgrade page has a "Download the Pro zip" button and the three steps, and says what WordPress shows when you upload Pro over this version.
* Changed: "licence" is now spelled "license" everywhere.
* Pro: license handling fixes, see the Pro changelog.

= 1.12.1 =
* Pro: fixed an update notice that could show again after updating. No change in the free version.

= 1.12.0 =
* New: entries your form plugin already marked as spam stay off your board. Checked against each form plugin: Gravity Forms, Fluent Forms, Forminator, Formidable, Ninja Forms (Akismet), Everest Forms, WS Form and Jetpack. On by default; untick it under Settings > General > Spam to bring spam in too.
* New: WordPress privacy tools. Tools > Export Personal Data and Erase Personal Data now include EntryVault entries (fields, notes, emails), found by email address.
* Fixed: EntryVault now also listens to the submission hook WS Form's free version fires, and skips WS Form drafts saved for later.
* Changed: the support line in this readme points to our contact page.

= 1.11.0 =
* New: Spanish and Korean translations ship with the plugin, so the admin shows in your site's language.

= 1.10.0 =
* New: EntryVault now captures from 17 form builders. Added: Jetpack Forms, MetForm, Kadence Forms, Otter Forms, Spectra Forms and Elementor Pro forms. Nothing to set up: if one of them is active, its entries arrive on your board.
* Improved: with Spectra Forms, a submission is kept even when the notification email fails to send.
* Note: Elementor Pro support follows Elementor's published developer documentation. If anything looks off with your Elementor forms, tell us and we will fix it quickly.

= 1.9.3 =
* Fixed: in the submissions list, short messages drifted to the right of their column instead of lining up.

= 1.9.2 =
* Improved: tags in the submissions list look the same as on the board.
* Improved: the Approval column only appears once you have approved or rejected an entry, instead of showing "Pending" on every row.

= 1.9.1 =
* Improved: an entry's panel shows the name of the form it came from instead of its number, a readable date, and a capitalised status.

= 1.9.0 =
* New: a cleaner admin. A real overview of what came in, what is waiting on you and what changed lately, plus a tidier board, entry panel, submissions list and settings.
* Fixed: deleting an entry left its emails behind. They are deleted with it now.
* Fixed: Health showed form plugin names like "Wpforms" instead of "WPForms".

= 1.8.0 =
* Maintenance release. Nothing changes in the free plugin.

= 1.7.0 =
* New: deactivating the plugin asks one optional question about what went wrong. Answering is optional, skipping deactivates straight away, and nothing from your site content is sent.

= 1.6.0 =
* New: WPForms Lite submissions are captured. Lite never saves an entry, so EntryVault used to skip them; they now arrive on the board like any other form. Paid WPForms forms with entry storage turned off are captured too.
* Fixed: tag pills on the Submissions list had no text colour and were hard to read on most tag colours. Text is now dark or white, whichever contrasts with the tag.
* Fixed: the Submissions list squeezed twelve columns into equal widths, so emails and messages wrapped one word per line. Columns now size to their content, messages show two lines, and ID, Pipeline, Owner and Updated start hidden (turn them back on under Screen Options).

= 1.5.0 =
* Fixed: the public table showed a lead's email address as their name when the form had no name field. It now shows "(no name)", visitors cannot search by email, and addresses inside a title are hidden.
* Fixed: the table's sort and page links were built from the current request, so rendering a page in the background could store links to wp-cron.php or admin-ajax.php. They now use the page's own address.
* Fixed: checkbox, dropdown, consent and file fields from Trinity Forms arrived as stored codes and raw JSON (`["a"]`, `1`, a file object with the server path). Choices now show their labels, consent reads Yes or No, files show their name, and no server path is ever shown or exported. Older entries are cleaned up on screen and in exports too.
* Fixed: Reports "Today", "This week", "This month" and "Sources" counted every pipeline while the rest of the screen showed one.
* Fixed: Export CSV ignored the tag and owner filters, so a filtered export held every lead. It now exports exactly what the list shows.
* Fixed: the Submissions list showed some owners as "#3" and only offered administrators in the owner filter and bulk "Assign owner". It now offers the same people as the board, including the roles ticked under Settings > Owners.
* Fixed: a crafted link could put any text into a Submissions notice. Notices now come only from the action you just ran (and the doubled period is gone).
* Fixed: a deleted note stayed readable on the open Timeline tab and through the REST API. Its text is gone from both straight away.
* Fixed: the CSV export repeated the "Email" heading when a form had its own Email field, and listed sources as ids like "contact-form-7".
* Fixed: after installing the free zip over Pro, WP-Cron logged "Cron reschedule event error" for the reply poll on every run.
* Changed: the Owner and Tags columns of the Submissions Table block say they are shown publicly, and Settings explains it.
* Small fixes: the stage filter groups stages by pipeline, message line breaks show in the detail panel, the timeline no longer prints internal event names, drag and drop announces card and stage names to screen readers, "Updated" never says "in 1 second", card dots show source names, the Message-ID uses your site's domain, and only the board screen loads the board's scripts.
* Docs: the readme now says what the update client sends, and Settings warns that a deactivated plugin prints the shortcode (token included) as text.

= 1.4.2 =
* Fixed: with another JnK plugin active, the whole site could stop loading ("There has been a critical error on this website"), and WordPress blamed the other plugin. Several plugins bundle the same licensing client, and PHP's code cache could load it twice. It is now safe to run any of them together.
* Fixed: "Send replies as" under Settings said "General saved." but never stored the name or address, so replies still went out as the site admin. It saves now, and replies use it.
* Fixed: the Submissions Table block showed every lead's email address to anyone who could open the page. The block now defaults to date, name and stage, like the shortcode, and the email column says it is shown publicly.
* Fixed: the timeline showed a stage move as numbers ("Moved from 1 → 2") and wrote it twice. It now reads "Moved from New to Contacted", once. Changing the owner from the card is recorded too, and a deleted note's text no longer stays readable on the timeline.
* Fixed: Reports "Time in stage" showed 0 for every stage. It now measures real moves.
* Fixed: a reply sent from a card carried two Message-ID headers, which mail clients and spam filters can disagree about. It carries one.
* Fixed: after sending a reply, the Email tab showed only an empty form. It now shows the conversation, and the subject defaults to what the person wrote instead of their own name.
* Fixed: filtering the submissions list to nothing said "No submissions yet"; clicking a submission's title opened the board instead of that submission; and every edit reset a card's "waiting" age. All three now do what they say.
* Fixed: the Health screen said "OK" with no form plugin detected, sources showed raw ids like "contact-form-7", the public table's "Access required." gave an editor no hint about the missing token, and links to a Settings tab did not open it.
* Changed: the Plugins-row Support link opens EntryVault's own Feedback & Support form instead of the closed wordpress.org forum.

= 1.4.0 =
* Maintenance release. The entry detail panel gains an empty extension slot for add-ons; nothing else in the free build changes.

= 1.3.2 =
* Fixed: replies sent from a card set a Reply-To address that nothing was collecting, unless you run the premium inbound-email feature. When the customer pressed Reply their message went to a mailbox that does not exist on most hosting, so it bounced or vanished and you never knew it had been sent. Replies now come back to your normal address.
* New: a sender name and address for outbound replies, under Settings. Without one WordPress sends as "WordPress", so somebody who wrote to your business received the answer from a stranger. Your site name and admin address are used by default.
* Fixed: the CSV export contained no submitted data at all — no subject, no message, no field values — and showed pipeline and stage as raw numbers. It now includes one column per submitted field, plus the tags and owner, with pipelines and stages by name.
* Fixed: re-importing a CSV reported the rows as imported when it had recognised them as duplicates and skipped them, so it always said "Imported: 3" and sent you looking for leads that were never added. Imports, duplicates and skipped rows are now counted separately.
* Fixed: the import's suggested mapping could point two columns at the title, and the loser was dropped entirely — importing Name, Email, Subject, Message stored the subject and silently lost the name. Only one column is chosen now, and picking two is refused with an explanation.
* Fixed: the Kanban board labelled every assigned card with a user number, such as "#4", because the list of people was never sent to it. It shows initials and the person's name again.
* Fixed: the funnel report showed 0% for a stage that genuinely held submissions, whenever the stage before it was empty. An undefined rate now shows as "—".
* New: the Submissions list shows a preview of the message, plus tags and owner columns, and can be filtered by tag and by owner. Tagging and assigning in bulk previously left no way to find those submissions again.
* New: the Health screen lists which form plugins EntryVault is capturing from, so "works with the forms you already use" can be confirmed without submitting a test entry.
* New: Settings shows each pipeline's ready-to-paste shortcode for the public submissions table, including its access token. The token was generated at activation and displayed nowhere, and the documented shortcode did nothing on its own because it needs a pipeline.
* Changed: the public submissions table no longer includes the email address by default. The documented usage published every lead's address on a public page. Add columns="…,email" if you want it.
* Improved: the board explains itself while empty, instead of showing five columns of "No submissions" with no indication that entries arrive automatically from your form plugins.
* Improved: replying from a card starts with a "Re:" subject and the original message quoted, rather than two empty boxes on a tab away from what was written.
* Improved: a dry-run import says "Would import", not "Imported", directly beneath the line stating that no rows were inserted.

= 1.3.1 =
* Fixed: filtering submissions by source returned no results for any source whose name contains a capital letter or a space — Gravity Forms, WPForms, Contact Form 7, Fluent Forms, Forminator and SureForms were all affected.
* Fixed: the same bug silently produced an empty CSV export when an export was filtered by source.
* Fixed: the plugin reported its version as 1.2.0 on the Health screen, in support emails and to the licence server, because the internal version constant was not bumped in the 1.3.0 release.

= 1.3.0 =
* New: a getting-started card on the Reports screen until the first submission arrives. Every figure reads zero on a fresh install, which looks like a plugin that does nothing rather than one with nothing to show yet — so it now says that EntryVault picks up your existing forms with nothing to reconfigure.
* Improved: an empty submissions list distinguishes "no submissions match these filters" from "nothing has arrived yet", and in the second case links the CSV importer.
* Improved: the submissions screen carries one plain line describing what Pro automates. No locked controls and nothing disabled.

= 1.2.0 =
* Fixed: the public submissions table shipped with no styling at all. Its stylesheet was written against class names the template never used, so not one rule applied and the `[entryvault_table]` shortcode inherited whatever your theme did to a bare table — stage labels in particular rendered as hard-edged blocks of raw colour. The table now has a proper card, header row and readable stage pills, with the text colour chosen per stage for contrast so a pale colour is never white-on-white.
* Fixed: the activity timeline printed raw JSON for tag, owner and stage-change events — entries like `{"tag_id":3,"tag_name":"Priority"}` instead of "Tagged Priority". Every event type now reads as a sentence.
* Fixed: the Daily Volume chart on the Reports screen drew a fixed-width row of bars that occupied the left sixth of its panel however wide the screen was. Bars now share the full width.
* Changed: the "Get EntryVault Pro" link carries campaign parameters so we can tell how many people reach the pricing page from inside the plugin. No content or usage data is collected, and the URL remains filterable via `entryvault_upgrade_url`.

= 1.1.4 =
* Fixed: the Submissions Table block now works in the block editor. It previously registered on the server but shipped no editor script, so the editor treated it as an unsupported block. The `[entryvault_table]` shortcode was unaffected.

= 1.1.3 =
* Improved: consistent author branding and new Settings, Upgrade, Docs and Support links on the Plugins screen. No functional changes.

= 1.1.2 =
* Maintenance and compatibility. The free tier is unchanged.

= 1.1.1 =
* Fixed: the Submissions list "Created" and "Updated" columns could overlap on narrow screens. They now show a relative time (e.g. "2 hours ago") with the full timestamp on hover.

= 1.1.0 =
* New: entry-capture adapters for Contact Form 7, Ninja Forms, Formidable Forms, WS Form and Everest Forms — now 11 supported form builders. Only adapters whose host plugin is active are loaded. Contact Form 7 support synthesizes a stable per-submission id, since CF7 stores no entries of its own.

= 1.0.8 =
* Fixed: two database-insert bugs that could silently drop submission data.

= 1.0.7 =
* Changed: internal identifiers (database tables, options, constants) now use the full `entryvault_` prefix to avoid conflicts with other plugins. Existing data is migrated automatically on update — no action needed.
* Changed: leaner package — the free build now contains only free-tier code.

= 1.0.6 =
* Security: the public submissions-table endpoint now requires a per-pipeline capability or a valid access token; the generic post-editing capability is no longer accepted for this data.
* Security: an access token is only ever created for a real pipeline from the admin, never from an unauthenticated front-end request.
* Changed: bulk actions (assign owner, add tag, archive/unarchive) are available to everyone who can manage submissions.

= 1.0.5 =
* Fixed: the Trinity Forms entry-capture adapter had drifted out of sync with Trinity Forms' own post-rename hook/table names and stopped capturing submissions; restored and renamed accordingly.

= 1.0.4 =
* Changed: minimum supported PHP is now 8.2 (8.1 reached end-of-life).
* Fixed: notes on a submission could not be deleted from the Kanban board (the delete control never appeared).

= 1.0.0 =
* Initial release.
* Entry capture adapters: WPForms, Gravity Forms, Forminator, Fluent Forms, SureForms.
* Kanban board (React + @dnd-kit), submission detail, notes, tags, owner assignment.
* Frontend submissions table via shortcode and Gutenberg block.
* CSV import (preview / dry-run / commit) and CSV export.
* Health page and REST endpoint.
* Feedback & Support form (sends to the author via your site email).

== Upgrade Notice ==

= 1.1.4 =
Fixes the Submissions Table block in the block editor. The shortcode was unaffected.

= 1.1.0 =
Adds Contact Form 7, Ninja Forms, Formidable Forms, WS Form and Everest Forms entry capture.

= 1.0.6 =
Security hardening for the public submissions-table endpoint. Recommended for all users.

== Development ==

EntryVault is open source (GPLv2-or-later) and ships uncompiled alongside its build output, so no external download is needed to read or rebuild it.

* All PHP is human-readable and shipped as-is (there is no PHP build step).
* The Kanban board's React source is included under `admin/assets/kanban/src/`. The compiled file `admin/assets/kanban/build/index.js` is generated from that source.
* The Submissions Table block's editor script (`blocks/submissions-table/index.js`) is authored by hand and shipped as-is — no build step.
* The board build uses @wordpress/scripts (https://www.npmjs.com/package/@wordpress/scripts):

`npm install`
`npm run build`

Running that regenerates the board's build output from source.
