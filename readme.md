# Blogroll & Podroll Block

- Contributors: pfefferle
- Donate link: https://notiz.blog/donate/
- Tags: blogroll, podroll, opml, links, feeds
- Requires at least: 6.8
- Tested up to: 7.2
- Stable tag: 2.4.0
- Requires PHP: 7.4
- License: GPL-2.0-or-later
- License URI: https://www.gnu.org/licenses/gpl-2.0.html

Share the blogs and podcasts you follow, and let other people subscribe to your list.

## Description

A blogroll is a list of the sites you read, put on your own site so other people can
find them. This plugin adds one block for that. You collect the links, the block renders
them on your page, and visitors can take the whole list with them into their feed reader.

It works for anything you want to recommend: blogs, podcasts, the people you know, the
sites of your local club.

**Adding a link is one field.** Paste the address and the plugin looks up the site's
name, description, icon and feed for you. You can correct all of it afterwards, and you
can fill in everything by hand if you prefer.

**Nothing to configure.** There is no settings page and no extra database table. The
list is part of the page it sits on, so it is backed up, revisioned and exported
together with that page.

**Other people can subscribe.** Your list is published as an OPML file, the format feed
readers use for subscription lists. Someone can hand that address to their reader and
follow everything you recommend, and readers can find it on your site by themselves. If
you change your list, their copy stays up to date. A page offers all its lists as one,
and a list that is not meant for that, a handful of tools you link for yourself, can be
left out of it in the block settings. It stays on the page and keeps its own address for
whoever wants it.

**Bring your list along.** Import the OPML export from your feed reader and the block is
filled in one go, instead of pasting a hundred links by hand.

**Say how you know someone.** You can mark an entry as a friend, a colleague, or someone
you have met. It shows up as a small note under the entry, and it is readable for tools
that map who knows whom.

**Sorting and paging for visitors.** Long lists get pages, and visitors can sort by name
or by what you added last. On a page with several lists, sorting or paging one leaves the
others as they are. There is no JavaScript in the list at all, every click is a normal
page load, and you can switch the sorting off per block.

## Frequently Asked Questions

### Where do I find the block?

In the editor, add a block and search for "Blogroll". Put it on any page or post. You
can have several, on one page or spread over many.

If you have more than one on a page, give each one a name. The names then group the
entries in the list people subscribe to, so a reader can tell them apart.

Every list also gets an anchor of its own, made from its name. A blogroll named
"Podcasts" can be linked as `https://example.com/links/#podcasts`, and
`https://example.com/links/?opml&group=podcasts` is the subscription list of that one
alone. The download link under the list uses it too. If you want a different anchor,
change the HTML anchor under Advanced in the block settings; if it is taken on that
page, the plugin adds a number, like it does with the slug of a post. Lists made before
this version get their anchor the first time the page is viewed.

### How do I add a link?

Paste the address of the site and the plugin fills in the rest: name, description, icon,
and the feed, if it finds one. Every link is a block of its own inside the list, so it
can be moved, duplicated, copied to another page and edited right where it is: name and
description in place, the address behind the name, the feed and the relationship in the
line below, the icon by clicking it.

### Can I import the subscriptions from my feed reader?

Yes. Every feed reader can export your subscriptions as an OPML file. Upload that file
in the block, paste its content, or give the plugin the address of an OPML file that is
already online.

Looking up extra details for each imported link is optional, so importing a list of two
hundred feeds does not fetch two hundred sites unless you ask for it.

### How do other people subscribe to my blogroll?

Add `?opml` to the address of the page your blogroll is on, for
example `https://example.com/links/?opml`. That is the address to hand to a feed reader.

You do not have to tell anyone about it. Pages with a blogroll announce it in their
HTML, and so does your homepage, so a reader that looks for it will find it. Sites that
collect blogrolls look at `https://example.com/.well-known/recommendations.opml`, which
lists all blogrolls on your site. Apps that show who you follow look at
`https://example.com/.well-known/following.opml`, one list of all the feeds in them, as
described in [FollowSpec](https://followspec.org/), part of [SocialSpec](https://socialspec.org/).

There is also a download link under the list, for people who prefer a file.

### Does it work for podcasts?

Yes. A podroll is a blogroll of podcasts, and both are the same kind of list. Podcast
apps read the same OPML files.

### Where are the settings?

There are none. Everything belongs to the block: which links, in which order, how many
per page, whether icons and sorting are shown.

### Does the plugin send data anywhere?

Only where you point it. When you paste a link, your site fetches that address to read
the site's name, feed and icon, and when you import a list from an address, your site
fetches that file. Nothing else leaves your server, and there is no tracking, no
analytics and no account anywhere.

### Does this need JavaScript?

Not for your visitors. The list, the sorting and the paging are plain HTML rendered on
your server. The editor uses JavaScript, like the rest of the block editor does.

### Where is the developer documentation?

The markup of the list, the OPML endpoints, the discovery links and the two REST
routes are described in the
[developer docs](https://github.com/pfefferle/wordpress-blockroll/blob/main/docs/developers.md).

## Screenshots

1. A blogroll on a page, with the sorting and a link to each feed.
2. The same list as an OPML file, which is what a feed reader gets when someone subscribes.

## Changelog

Project and support maintained on github at [pfefferle/wordpress-blockroll](https://github.com/pfefferle/wordpress-blockroll).

### 2.4.0

* Blogroll files are no longer served on a site that is closed, for example by a Coming Soon page or a private-site plugin. The plugin now waits for those checks before it answers. See #60.
* On WordPress 7.2 or newer, feeds get their `<source:blogroll>` element through the new `wp_feed_namespaces` filter. On older versions of WordPress, feeds no longer carry it. See #65.
* For developers: `Opml::render()` runs on `template_include` now, not on `template_redirect`, and `Opml::feed_namespace()` and `Opml::feed_namespace_start()` are gone.
* Updated development dependencies.

### 2.3.0

* Blogroll files now also open as a readable page in browsers without XSLT. A small script builds the page instead of the XSL stylesheet. See #52.
* The readable page follows the dark mode of the system, and its icon is centered on small screens.
* The text of the readable page can be translated now, like the rest of the plugin.
* For developers: `templates/opml.xsl` is gone. The files load `templates/opml.js` instead, registered as the `blockroll-opml` script.
* The plugin has an icon and banners for the plugin directory now.
* Updated development dependencies.

### 2.2.0

* Apps that show who you follow can now find the feeds of your blogrolls at `/.well-known/following.opml`, as described in [FollowSpec](https://followspec.org/). If the SocialSpec plugin is active, the feeds are added to its list instead. See #47.
* Without any blogroll, `/.well-known/recommendations.opml` now answers with an empty list instead of the home page.
* Apps on other sites can now read every blogroll file in the browser, not only the list of followed feeds.
* A blogroll on a page behind a password stays behind it: it is no longer in the lists of the site, and its file only opens once the password was entered.
* Every list of the whole site also has an address that works without pretty permalinks: `?opml=directory`, `?opml=recommendations` and `?opml=following`.
* The list of followed feeds opens as a readable page in the browser, like the other blogroll files. It is sent as XML for that, not as `text/x-opml` as FollowSpec suggests.
* For developers: `Opml::directory()` and `Opml::DIRECTORY` are gone. Each list of the whole site has a class of its own now, `Directory`, `Recommendations` and `Following`, see the developer documentation.
* Release archives no longer contain the ESLint configuration.
* Updated development dependencies.

### 2.1.1

* The site-wide OPML index now lists each listed blogroll separately, with its own name and subscription address, instead of combining all lists on a page into one entry. Unlisted blogrolls stay out of the index.
* The OPML page now explains what a subscription list is and how to import it into a feed reader.
* Updated development dependencies.

### 2.1.0

* Sorting and paging mean one list now. On a page with several blogrolls, sorting one no longer sorts the others, and paging one no longer pages them. The links say which list they mean, with the name every list has anyway: `?blockroll-sort=name&group=podcasts`. Links from before this version still sort and page every list on the page. Reported in #2.
* A list can be left out of the subscription list of its page, in the block settings. It keeps its own address and its own download link. A page whose lists are all left out is no longer offered to feed readers as a whole. A list you add to a blog post starts out that way.
* Fixed relationships getting lost when you type them: pressing Enter now picks the first match, so "fr" becomes "friend", and a word that is no relationship stays in the field.

### 2.0.0

* Every link is a block of its own now. You can move it, duplicate it, copy it to another page, and edit it where it shows: the name and the description in the list, the address behind the name, the feed and the relationships in the line below, the image by clicking it.
* Adding a link looks the site up and fills in what it finds, and says so when the site is already in the list.
* Lists made before this version keep working as they are. They get their links as blocks the first time you open the page in the editor, and the file of a page nobody opens again is rendered the way it always was.
* The list can be styled with the colors, spacing and typography of your theme, like any other block.
* Needs WordPress 6.8 or newer.

### 1.2.0

* Every list has an anchor of its own now, made from its name, so you can link to one blogroll on a page: `https://example.com/links/#podcasts`. The sorting and paging links jump back to the list instead of the top of the page.
* Each list on a page with several blogrolls can be subscribed to on its own, with `?opml&group=podcasts`. The download link under a list points at that list, and the file is named after it.
* Feed readers find every list on a page, not only the page.
* Lists made before this version get their anchor the first time the page is viewed. If you type an anchor another block already has, the plugin adds a number, like it does with the slug of a post.
* Other plugins can now offer lists of their own, the Friends plugin for example. Such a list shows up as a choice in an empty block and stays in sync with the plugin it comes from. Contributed by @akirk.
* Fixed the subscription list breaking when a site describes itself with characters like `’` written as an HTML entity.

### 1.1.0

* If a page has more than one blogroll, the subscription list keeps them apart. Each list becomes its own group, named after the block.
* You can give a blogroll a name in the block settings. Renaming the block in the editor does the same.
* The subscription list also has a file-like address now: add `.opml` to the page address, for example `https://example.com/links.opml`.
* Feed readers can now find the page itself, not only the OPML file, when they look for your blogroll.
* A static front page now announces the blogrolls on your other pages as well.
* When you paste the address of a site that has a blogroll of its own, the plugin now picks up the name and icon of that site, not the first entry of its list.
* Fixed a warning in the feed of your site, and the plugin no longer touches the output of other plugins there.
* The first field gets the focus when you open the "Add link" or the "Import links" window.
* Live preview and screenshots in the plugin directory.
* Needs WordPress 6.5 or newer now.

### 1.0.0

* First release.

## Installation

Follow the normal instructions for [installing WordPress plugins](https://wordpress.org/documentation/article/manage-plugins/).

### Automatic Plugin Installation

To add a WordPress Plugin using the [built-in plugin installer](https://wordpress.org/documentation/article/manage-plugins/#installing-plugins):

1. Go to Plugins > Add New.
1. Type "`blogroll`" into the **Search Plugins** box.
1. Find the WordPress Plugin you wish to install.
    1. Click **Details** for more information about the Plugin and instructions you may wish to print or save to help setup the Plugin.
    1. Click **Install Now** to install the WordPress Plugin.
1. The resulting installation screen will list the installation as successful or note any problems during the install.
1. If successful, click **Activate Plugin** to activate it, or **Return to Plugin Installer** for further actions.

### Manual Plugin Installation

There are a few cases when manually installing a WordPress Plugin is appropriate.

* If you wish to control the placement and the process of installing a WordPress Plugin.
* If your server does not permit automatic installation of a WordPress Plugin.
* If you want to try the [latest development version](https://github.com/pfefferle/wordpress-blockroll).

Installation of a WordPress Plugin manually requires FTP familiarity and the awareness that you may put your site at risk if you install a WordPress Plugin incompatible with the current version or from an unreliable source.

Backup your site completely before proceeding.

To install a WordPress Plugin manually:

* Download your WordPress Plugin to your desktop.
    * Download from [the WordPress directory](https://wordpress.org/plugins/blockroll/)
    * Download from [GitHub](https://github.com/pfefferle/wordpress-blockroll/releases)
* If downloaded as a zip archive, extract the Plugin folder to your desktop.
* With your FTP program, upload the Plugin folder to the `wp-content/plugins` folder in your WordPress directory online.
* Go to the Plugins screen and find the newly uploaded Plugin in the list.
* Click **Activate** to activate it.
