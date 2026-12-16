# EntryVault

Turns form submissions into a small CRM inside WordPress. It catches entries from the form plugins you already use and puts them on one Kanban board, where you can move them through stages, tag them, assign them and reply to them.

[Website](https://jnkplugins.com/entryvault/?utm_source=github) · [Demo video](https://www.youtube.com/watch?v=JmBZw7nU8R8) · [Download](https://license.jnkplugins.com/download/entryvault?src=github)

## What's free

- Captures from Contact Form 7, WPForms (Lite too), Gravity Forms, Fluent Forms, Forminator, Ninja Forms, Formidable, Elementor Pro forms and more. No shortcode changes needed.
- Drag-and-drop Kanban board with a default pipeline (New, Contacted, Qualified, Won, Lost)
- Tags, threaded notes, an activity timeline, owner assignment
- Reply to a lead by email from their card
- Reports: by stage, by source, daily volume, funnel, time in stage
- Unlimited entries, CSV import and export
- Public submissions table (shortcode + block)
- Entries your form plugin already marked as spam stay off the board

Pro adds automations, IMAP reply tracking, Mailchimp/MailerLite, signed webhooks, multiple pipelines and backfill of old entries.

## Install

The easy way is the download page:

**[Download EntryVault free](https://license.jnkplugins.com/download/entryvault?src=github)**

Upload the zip under Plugins > Add New > Upload Plugin and activate it. The zip from that page has a free licence built in, so the plugin updates itself from your WordPress dashboard. You don't type in a key and you don't need an account. Email is optional.

You can also clone this repo into `wp-content/plugins/entryvault`. That copy works fine, but it **won't update itself**, because the licence comes with the download. Pull new tags yourself, or grab the zip above once and let it handle updates from then on.

Requires WordPress 6.2+ and PHP 8.2+.

## Updates and privacy

The download-page build checks `api.jnkplugins.com` for new versions. That request carries your site address, the free licence key and version numbers. Nothing else leaves your site: entries, notes and replies stay in your own database.

## Pro

Pro is the same plugin, turned on with a Pro license key. Paste the key in EntryVault Settings, under License, and click "Install Pro now". Pro installs over the free version, and your data and settings stay as they are.

See [EntryVault pricing](https://jnkplugins.com/entryvault/pricing.php?utm_source=github). The founder price is $39 a year for 3 sites, $69 for 10 or $129 for unlimited, for the first 100 paid customers (list price $55, $99 and $185). You renew at the plan price from the day you bought it. Lifetime licences start at $149. [All Access](https://license.jnkplugins.com/bundles?utm_source=github) gets you all three JnK plugins for less than buying them one by one.

This repo holds the free version's code. The Pro features' code isn't published here; it arrives when you install Pro with your key.

## Help

Questions or bugs: open an issue here, or email support@jnkplugins.com.

## License

GPLv2 or later. See `LICENSE.txt`.

The code in this repo is generated from each release, so pull requests can't be merged directly. If you send one anyway, we'll port the change by hand and credit you.
