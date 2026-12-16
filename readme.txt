=== SponMan – Sponsor Manager ===
Contributors: wpinde
Tags: sponsors, sponsoring, logos, partners, clubs
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.9.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage the sponsors of your club or organization and show their logos on your website with a shortcode or block.

== Description ==

Sponsor Manager is made for clubs, associations, events and other organizations that work with sponsors. It keeps the sponsor data in your own WordPress installation and shows the sponsors you publish on your website.

**Manage sponsors**

* Sponsors with logo, website, description, address, contact data, status and internal notes
* Categories with color and order, for example main sponsor, partner and supporter
* Projects and departments, for example a festival or the football department
* Order of the sponsors by dragging
* Archive instead of deleting; only archived sponsors can be deleted permanently
* Dashboard with figures, new sponsors per month and the development over the years
* Import and export as CSV, with a check before anything is saved
* Setup assistant with optional example data

**Show sponsors on the website**

* Shortcode `[sponsor_manager]` and the block "Sponsors" for the block editor
* Logo grid or list, filtered by category or project, grouped with headings
* Saved displays with their own design that can be reused on several pages
* A single sponsor with `[sponsor_manager_single]`
* Contact box of your organization with address and a "Become a sponsor" button, as the block "Sponsor contact" or with `[sponsor_manager_contact]`
* Only sponsors you publish appear. Address, phone, e-mail and internal notes never leave the admin area.

**Built for WordPress**

* Four user roles for the sponsoring team, and a page to decide which role may view, edit, publish, delete, import and export
* Works with the personal data export and erasure tools of WordPress
* REST API: public read-only routes for published sponsors; sponsors, categories, projects and displays for signed-in users with the matching permission
* No external scripts, fonts or trackers, no telemetry
* Translation-ready; German is included

Sponsor Manager is developed by WP-in (https://www.wp-in.de/).

== Installation ==

1. Install the plugin through the "Plugins" screen in WordPress or upload the folder `sponman` to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open "Sponsor Manager" in the admin menu. The setup assistant leads through the first steps.
4. Create categories and add your sponsors, or import an existing list as a CSV file.
5. Tick "Show on the website" for every sponsor that may appear publicly.
6. Insert the shortcode `[sponsor_manager]` or the block "Sponsors" into a page.

The plugin requires WordPress 6.9 or newer and PHP 8.3 or newer.

== Frequently Asked Questions ==

= A sponsor does not appear on the website. Why? =

Check that "Show on the website" is ticked, that the sponsor is not archived and that the page does not filter by another category or project.

= Which data is public? =

Only name, logo, description and website of published sponsors, plus the names of categories and of projects you have released for the website. Address, phone, e-mail and internal notes are never shown.

= Which shortcodes are there? =

`[sponsor_manager]` shows the published sponsors. Useful attributes: `columns="3"`, `names="yes"`, `category="gold"`, `project="festival"`, `group="category"` or `group="project"`, `layout="list"`, `orderby="name"`, `limit="8"`, `link="no"` and `display="main"` for a saved display. `[sponsor_manager_single id="15"]` shows one sponsor, `[sponsor_manager_contact]` the contact data of your organization. The page "Help" in the plugin lists them all.

= A change is not visible on the website. =

The plugin renews its own cache after every change and asks common cache plugins to clear theirs. If the old page still appears, clear the cache of the cache plugin, of the hosting provider or of the CDN by hand.

= Does the plugin keep my data when it is deactivated or deleted? =

Yes. Deactivating and deleting keep all data, unless the removal of all data is switched on in the settings.

= Does it work on a multisite network? =

Yes. Every site of the network has its own sponsors and settings.

= Does the plugin send data to other servers? =

No. It loads no external scripts or fonts and contains no tracking.

== Screenshots ==

1. Dashboard with figures, charts and the available shortcodes.
2. Sponsor list with logo, categories, projects and status.
3. Sponsors on the website: logo grid grouped by category, and the list with descriptions.
4. Saved display with layout and design options and a live preview.

== Changelog ==

= 0.9.10 =
* Security: deleting through the REST API follows the rules of the admin pages: archiving needs the permission to edit, deleting for good the permission to delete.
* Security: the headings and cells of an imported CSV file are sanitized before they are stored.

= 0.9.9 =
* Changed: the plugin is now called "SponMan – Sponsor Manager"; its folder and text domain are `sponman`. Shortcodes, blocks, the REST namespace and all stored data stay as they are.
* Security: REST routes that change or delete an entry now also need the permission to read it, because they answer with the entry.
* Changed: translations are loaded by WordPress itself; core files are only included where they are not loaded yet.

= 0.9.8 =
* Added: add-ons can show their own version in the header of the plugin pages.

= 0.9.7 =
* Added: extension points that let add-ons show their own columns in the sponsor list.

= 0.9.6 =
* Added: an extension point that lets add-ons hide sponsors from the public output.

= 0.9.5 =
* Added: extension points for add-ons: a place below the sponsor form, and add-on tables are removed together with the plugin data when "Delete all data on uninstall" is switched on.

= 0.9.4 =
* Added: the button of the contact box can lead to a page chosen from a list (Settings, block, or the attribute button_page); the link follows the page when its address changes.
* Added: the page "Roles & permissions" shows how many users have each role.
* Added: REST API: number of sponsors per category and project, filters type and is_active for projects, the routes sponsors/order and organization.

= 0.9.3 =
* Added: four user roles (Sponsoring manager, staff, finance, read-only) and the page "Roles & permissions" to decide which role may do what. Administrators keep all permissions.
* Added: block "Sponsor contact" for the contact box of the organization.
* Added: the contact box can show the address of the organization and a button "Become a sponsor" that leads to a page or an e-mail address (Settings, or the attributes address, button, button_text and button_url).
* Added: REST API routes for categories, projects and displays, the public route public/sponsors/{id}, and a schema for every route.
* Added: section "For developers" on the help page.

= 0.9.2 =
* Fixed: the plugin header is as wide as the list below it, and several categories in the display form no longer stick together.

= 0.9.1 =
* Fixed: a finding of Plugin Check in the search for the example logos.

= 0.9.0 =
* First version prepared for the WordPress.org plugin directory.
* Changed: description, installation notes and frequently asked questions in the readme; the dashboard no longer calls the plugin a development version.

= 0.3.19 =
* Changed: refreshed design of all plugin pages (header, cards, dashboard figures, tables and forms).
* Changed: on smaller screens the sponsor list hides the columns "Number" and "ID" to give the name more room.

= 0.3.18 =
* Changed: the plugin pages use the full width of the admin area.
* Fixed: labels in the sponsor list no longer break in the middle of a word.

= 0.3.17 =
* Fixed: the sponsor list gives the name enough room again; project labels no longer run into the status column.

= 0.3.16 =
* Added: displays can be grouped by project or department: [sponsor_manager group="project"]. Only projects released for the website in their form appear as headings; all other project names stay internal.
* Added: the export can be limited to a status, a category or a project.
* Added: the import can create categories and projects that do not exist yet.
* Added: the lines with remarks of an import can be downloaded as CSV.
* Changed: users who may import but not export now reach the Import / Export page.

= 0.3.15 =
* Changed: the plugin author on WordPress.org is now named in the readme.

= 0.3.14 =
* Added: the order of the sponsors on the website can be changed by dragging (button "Change order" in the sponsor list), for all sponsors or within a category.
* Added: the sponsor list shows the projects and departments of each sponsor.

= 0.3.13 =
* Added: displays can be duplicated, and their shortcode can be copied with one click.
* Added: the number of sponsors per page can be set under "Screen Options" in the sponsor list.
* Added: the dashboard has buttons for the most common steps and lists the sponsors added last.
* Added: hooks for extensions to add figures and cards to the dashboard.

= 0.3.12 =
* Added: shortcode [sponsor_manager_contact] shows logo, name, e-mail, phone and website of the organization from the settings, for example below the sponsors. Nothing of this is public without the shortcode.
* Added: more design settings per display: columns on tablets and on phones, inner spacing, border width and the width of the logo column in the list. Existing displays look as before.
* Added: diagnostic report on the System status page, to copy into a support request. It contains no sponsor data.
* Added: System status also shows the number of records, the active theme and the active plugins.
* Changed: the header of the plugin pages shows name and logo of the organization.

= 0.3.11 =
* Added: REST API under sponsor-manager/v1. The public route public/sponsors returns published sponsors with their public fields only; the routes for managing sponsors and for figures need a signed-in user with the matching permission.
* Added: the sample data of the setup assistant now includes sample logos, a sample project and a sample display. A hint on the dashboard and in the sponsor list reminds of existing sample data.
* Added: translation template (.pot) for translators.

= 0.3.10 =
* Added: help page with first steps, an overview of the menu, the shortcodes and answers to common questions.
* Added: after a change to sponsors, common page cache plugins (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, Cache Enabler, SiteGround Optimizer, WP-Optimize) are asked to clear their cache.
* Improved: outdated cached sponsor displays are removed from the database right away.
* Changed: the admin header shows the plugin name only.

= 0.3.9 =
* Changed: the plugin is now called Sponsor Manager. The shortcodes are [sponsor_manager] and [sponsor_manager_single], the block is sponsor-manager/sponsors.
* Note: this development version does not take over data from earlier development versions.

= 0.3.8 =
* Maintenance: code annotations for the official Plugin Check tool. No functional changes.

= 0.3.7 =
* New: setup assistant in eight steps (organization, logo and contact, currency, categories, first sponsor, website display). Every step can be skipped.
* New: optional sample sponsors and categories, clearly marked and removable with one click.
* New: logo, e-mail, phone and website of the organization in the settings.

= 0.3.6 =
* New: support for the WordPress privacy tools. Sponsor data can be exported by e-mail address; an erasure request removes contact data and internal notes and keeps the sponsor.
* New: suggested text for the privacy policy.

= 0.3.5 =
* Fixed: country names are shown even if the PHP extension intl is missing.

= 0.3.4 =
* New: dashboard with new sponsors per year, filters by year, category and project or department, two charts and breakdowns by status, category and project.

= 0.3.3 =
* New: large CSV files (up to 10,000 sponsors, 5 MB) are checked and imported step by step with a progress bar.

= 0.3.2 =
* New: export all sponsors as a CSV file, protected against formula injection in spreadsheet programs.
* New: import sponsors from a CSV file with column assignment, check before saving, duplicate detection and a report of faulty lines.
* New: capability sponman_import_data for the import (administrators).

= 0.3.1 =
* New: projects and departments, assignable to sponsors.
* New: sponsor list can be filtered by project or department.
* New: show the sponsors of a project on the website with [sponsor_manager project="..."], in saved displays and in the block.

= 0.3.0 =
* New: block "Sponsors" for the block editor, with live preview, own settings or a saved display.

= 0.2.2 =
* New: saved displays with their own layout, sponsor selection and design, used with [sponsor_manager display="..."].
* New: design options: logo height, spacing, alignment, background, border, corner radius, hover effect and heading level.
* New: live preview while editing a display.

= 0.2.1 =
* New: show sponsors on the website with the shortcodes [sponsor_manager] (logo grid or list) and [sponsor_manager_single].
* New: filter by category, group by category, choose columns, order and link behavior.
* New: sponsor links are marked with rel="sponsored" by default.
* New: shortcode overview on the dashboard, ID column in the sponsor list.

= 0.2.0 =
* New: manage sponsors with search, status views, category filter, sorting and bulk actions.
* New: sponsor form with master data, address, contact details, logo from the media library, public description and internal notes.
* New: sponsor categories with color and order; a sponsor can belong to several categories.
* New: archive sponsors instead of deleting them; only archived sponsors can be deleted permanently.

= 0.1.0 =
* Technical foundation: plugin bootstrap, module registry, database migrations and capabilities.

== Upgrade Notice ==

= 0.9.10 =
Security improvements for the REST API and the CSV import. No changes to existing data.

= 0.9.9 =
New plugin name and folder (sponman). Coming from 0.9.8 or older: deactivate and remove the old plugin "Sponsor Manager" first, then install this version. Data is kept as long as "Delete all data on uninstall" is switched off.

= 0.9.8 =
Technical preparation for add-ons. No visible changes, no changes to existing data.

= 0.9.7 =
Technical preparation for add-ons. No visible changes, no changes to existing data.

= 0.9.6 =
Technical preparation for add-ons. No visible changes, no changes to existing data.

= 0.9.5 =
Technical preparation for add-ons. No visible changes, no changes to existing data.

= 0.9.4 =
New: page choice for the contact button, user numbers per role, more REST API. No changes to existing data.

= 0.9.3 =
New: user roles with a permissions page, a contact block and more REST API routes. No changes to existing data.

= 0.9.2 =
First version prepared for the WordPress.org plugin directory. No changes to data.
