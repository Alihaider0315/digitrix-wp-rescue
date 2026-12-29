=== Digitrix Site Rescue — Critical Error Log & Health Guard ===
Contributors: digitrixplugins
Tags: critical error, error log, fatal error, site health, troubleshooting
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See WordPress "critical error" crashes in plain language: what broke, which plugin or theme caused it, plus a simple site health checklist.

== Description ==

When WordPress shows **"There has been a critical error on this website"**, it rarely tells you *what* broke or *which plugin or theme* caused it. Digitrix Site Rescue does:

* **Critical error log** — fatal PHP errors are captured automatically and stored (the last 50) under **Tools → Digitrix Site Rescue**, with the time, a plain-language explanation, the file and line, and whether the source was a plugin, theme, must-use plugin or WordPress core.
* **Admin alerts** — administrators (only) see a dashboard widget and an admin notice when a fatal error was logged in the last 24 hours. Nothing is ever shown to visitors or lower-privilege users.
* **Site health checklist** — PHP version, WordPress version, memory limit, debug mode, permalink structure, persistent object cache and registered image sizes, each marked Pass / Check this with a simple explanation.
* **Speed quick info** — factual information only (active plugin count, active theme, object cache status). Digitrix Site Rescue does not invent speed scores.
* **You stay in control** — logging can be switched off and the log cleared at any time. Both actions require the `manage_options` capability and a nonce.

== Privacy and external services ==

This plugin contacts no external service, contains no tracking, and sends no data anywhere. Error log entries (time, message, file and line) are stored only in your own site's database, are visible only to administrators, and can be cleared at any time from Tools → Digitrix Site Rescue.

== Installation ==

1. Upload the `digitrix-site-rescue` folder to `/wp-content/plugins/`, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Visit **Tools → Digitrix Site Rescue** to see the error log and health checklist.

== Frequently Asked Questions ==

= What kinds of errors are logged? =

Only fatal PHP errors — the ones that stop a page from loading (E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR and E_USER_ERROR). Warnings and notices are not stored.

= How many errors are kept? =

The last 50. Older entries are removed automatically, and the log is stored in a non-autoloaded option so it never slows down your site.

= Can visitors see the error log? =

No. The log, the admin notice and the dashboard widget are only visible to users with the `manage_options` capability (usually administrators).

= Does Digitrix Site Rescue fix the errors for me? =

No. It tells you exactly what broke and where, in plain language, so you (or your developer) can fix the right plugin, theme or setting quickly.

== Screenshots ==

1. The Digitrix Site Rescue page: critical error log with plain-language sources.
2. Site health checklist with Pass / Check this badges.
3. Dashboard widget alerting administrators to recent critical errors.

== Changelog ==

= 1.0.0 =
* Initial release: fatal error logging (last 50), admin notice and dashboard widget, health checklist, speed quick info, logging on/off setting and clear-log action.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
