=== Simple Download Monitor ===
Contributors: Tips and Tricks HQ, Ruhul Amin, josh401, mbrsolution, alexanderfoxc
Donate link: https://www.tipsandtricks-hq.com
Tags: download, downloads, count, counter, tracker
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 4.1.7
License: GPLv2 or later

Easily manage downloadable files and monitor downloads of your digital files from your WordPress site.

== Description ==

I developed the Simple Download Monitor plugin because I needed a nice way to manage my digital downloads and monitor the number of downloads of my files and documents.

This plugin is very useful for managing and tracking your digital file download counts.

You can password protect your downloadable files and documents too (visitors will require a password before downloading the file when you use this option).

You can configure downloadable files from your WordPress admin dashboard via an elegant user interface. Then allow your visitors to download the files and this plugin will monitor which files get downloaded how many times.

The plugin will log the IP addresses of the users who download your digital files and documents. It will also log the date and time of each download.

It has a very user-friendly interface for uploading, managing, monitoring and tracking file downloads.

https://www.youtube.com/watch?v=SjVaanbulRU

= Simple Download Monitor Features =

* Add, edit and remove downloads from an easy to use interface.
* Drag and drop file and document uploads.
* Assign categories and tags to your downloadable files and documents.
* Rich text editor for editing your download item description.
* Use shortcodes to display a download now button on a WordPress post or page.
* Show trackable download now buttons for your files anywhere on your site.
* Shortcode to create a direct download link for a file. Useful for hotlinking.
* Download counter for each file.
* Ability to set a download count offset for each file.
* Track IP addresses of the users who downloaded your files.
* Track date and time of each file downloads.
* Track the usernames of the users downloading the files.
* Track the User Agent of the visitors downloading the files.
* Track the Referrer URL to see which page the downloads are coming from.
* Option to setup secure downloads for your files (the URL of the downloadable file will be hidden).
* Option to upload a thumbnail image for each of your downloadable files.
* Option to use a nice looking template to show your download now buttons.
* Ability to search and sort your downloadable files in the admin dashboard.
* Ability to create a search page and allow your visitors to search your downloads.
* Track the number of downloads for each of your files.
* Track the visitors country.
* View the daily download counts of your items in a chart.
* WordPress Shortcode for embedding a download link for a file.
* Tinymce button in the WordPress post/page editor so you can easily add the shortcode.
* You can customize the "Download Now" button text of an item to anything you want.
* Ability to add the download now buttons to your sidebar widget.
* Create password protected download now buttons. Users will only be able to download the file if they enter the correct password. [View the tutorial](https://www.tipsandtricks-hq.com/create-a-password-protected-download-file-6838)
* Option to add additional security to your downloadable files with the [Enhanced File Protection Feature](https://simple-download-monitor.com/enhanced-file-protection-securing-your-downloads/).
* Shortcode to show the download counter of a file. Use it to show off your file download count.
* Shortcode to show all the downloads from a particular category.
* Shortcode to embed a file tree browser for your downloadable files. The file browser is ajax based and it shows the files structured by categories.
* Ability to open the downloads in new browser window or tab. When your users click on a download button, it will open in a new window or tab.
* Ability to show your downloads in a grid display. [View the tutorial](https://www.tipsandtricks-hq.com/show-file-downloads-in-a-nice-grid-display-7273)
* Export all the file download logs to a CSV file.
* Ability to reset the log entries.
* Ability to trim the download log entries.
* Shortcode to show a number of latest downloads to your visitors.
* Shortcode to show a number of popular downloads to your visitors.
* Ability to disable the download monitoring (logging) for certain items (or all items).
* You can also choose to only monitor downloads from unique IP address only.
* Option to specify file size info so it can be shown to your visitors. [View the tutorial](https://simple-download-monitor.com/how-to-show-file-size-info-of-your-downloads/)
* Option to specify version number info for the download item so it can be shown to your visitors.
* Option to show the download published date.
* Option to restrict downloads to logged-in users only. [View the tutorial](https://simple-download-monitor.com/offering-downloads-to-logged-in-users-members-only/)
* There is an option to show an ajax file tree browser so your visitors can browse all your files and download the ones they want.
* Option to ignore download count from bots.
* Option to add Google reCAPTCHA to your download buttons.
* Option to add Cloudflare Turnstile CAPTCHA to your download buttons.
* Option to add Terms and Conditions to your download buttons.
* Ability to easily clone/copy your existing download items.
* Ability to insert Adsense or other Ad code inside the download item display.
* Gutenberg block to insert download now buttons on a post or page.
* Option to override the default template by placing a custom template file in the active theme’s directory.
* The stats menu can show you the top downloads, downloads by date, country, browser etc.

View more details on the [download monitor plugin](https://simple-download-monitor.com/) page.

= Language Translations =

The following language translations are already available for the download monitor plugin:

* English
* German
* Spanish
* French
* Italian
* Russian
* Dutch
* Portuguese (Brasil)
* Hebrew

= Simple Download Monitor Plugin Usage =

Once you have installed the plugin, go to "Downloads -> Settings" interface to configure some options

**A) Configure Download Monitor basic settings**

* Admin Options: Remove Tinymce Button - Removes the SDM Downloads button from the WP content editor (default: unchecked).
* Color Options: Download Button Color - Select a default color of the download button (default: green).

**B) Add a new download**

To configure a new download follow these steps:

1. Go to "Downloads->Add New" interface in your WP admin
1. Enter a title for your download
1. Add a description for the download
1. Select the file from your computer and upload it (or use an URL of the file)
1. Select an image for the download (it will be displayed as a thumbnail on the front end)
1. Publish it

You can view all of your existing downloads from the "Downloads->Downloads" interface.

**C) Create a download button**

Create a new post/page and click the "SDM Downlaods" TinyMCE button to insert a shortcode (This button will only show up if you haven't unchecked it in the settings). You can choose to display your download with a nice looking box or just a plain download link/button.

Example Shortcode Usage:

`[sdm_download id="271" fancy="1"]`  (embed a download button inside a box with other information e.g. Thumbnail, Title and Description)

`[sdm_download id="271" fancy="0"]`  (embed a plain download button/link for a file)

`[sdm_download id="271" fancy="0" color="blue"]`  (embed a plain download button/link for a file with a blue color)

**D) Download logs**

You can check the download stats from the "Downloads->Logs" interface. It shows the number of downloads for each files, IP address of the user who downloaded it, date and time of the download.

== Detailed Usage Documentation ==

View more usage instructions on the [Download Monitor Plugin](https://simple-download-monitor.com/) page.

== Github Repository ==

https://github.com/Arsenal21/simple-download-monitor

If you need extra action hooks or filters for this plugin then let us know.

== 3rd Party or External Libraries/Services ==

This plugin connects to the following external services. No data is sent to them except as described below.

**ipwho.is (visitor country lookup for the download logs)**

When a download is logged, the plugin sends the visitor's IP address to the ipwho.is API to find the visitor's country, which is saved in the download log. The result is cached on your site for 7 days, so repeat downloads from the same IP address don't send it again.

* The IP address is not sent when the "Do Not Capture IP Address" option is enabled in the plugin settings, when it is a private or local network IP address (for example, 127.0.0.1 or 192.168.x.x), or when the download isn't logged (for example, when the download logs are turned off, for bots with "Do Not Count Downloads from Bots", or when the download is refused).
* Developers can use the "sdm_ip_info" filter to look up the country with their own provider instead (for example, a local database), so the IP address isn't sent to ipwho.is.
* Service: https://ipwhois.io/
* Terms of Service: https://ipwhois.io/terms
* Privacy Policy: https://ipwhois.io/privacy

**Google reCAPTCHA (only when enabled in the plugin's Advanced Settings)**

When reCAPTCHA is enabled, your site loads the reCAPTCHA script from Google (with reCAPTCHA v2 on every front-end page, with reCAPTCHA v3 on pages with a download button), which collects information from the visitor's browser to check that the visitor is human. When a download is requested, the plugin sends the reCAPTCHA response token and your secret key to Google's verification API.

* Service: https://developers.google.com/recaptcha
* Terms of Service: https://policies.google.com/terms
* Privacy Policy: https://policies.google.com/privacy

**Google Charts (admin Stats page only)**

The plugin's Stats page in the WordPress admin loads the Google Charts library from Google to draw the download charts. The chart data (download counts by date and by country) is drawn in the admin's browser. If you enter a Google Maps API key in the plugin's Advanced Settings, it is used by the "Downloads by country" chart. Site visitors are not affected.

* Service: https://developers.google.com/chart
* Terms of Service: https://developers.google.com/chart/terms
* Privacy Policy: https://policies.google.com/privacy

== Installation ==

1. Go to the Add New plugins screen in your WordPress admin area
1. Click the upload tab
1. Browse for the plugin file (simple-download-monitor.zip)
1. Click Install Now and then activate the plugin

== Frequently Asked Questions ==

= Where can I find complete documentation for this plugin? =
You can find the full documentation for this plugin on the [Simple Download Monitor plugin documentation](https://simple-download-monitor.com/download-monitor-tutorials/) page.

= Can this plugin be used to offer free downloads to the users? =
Yes.

= What file formats can I upload? =
You can pretty much upload all common file types.

= Can I use external file URLs? =
Yes, you can use both local paths and external URLs.

= Can I password protect a downloadable file? =
Yes.

= Can I add additional security to protect my downloadable files? =
You can add additional security to your downloadable files with the [Enhanced File Protection Feature](https://simple-download-monitor.com/enhanced-file-protection-securing-your-downloads/).

= Can I show the file download counts to my visitors? =
Yes.

= Can I show all downloads from a category? =
Yes.

= Can I show an ajax file tree browser using this plugin? =
Yes.

= Can I show a number of latest downloads to my usrs? =
Yes.

= Can I track downloads from unique IP address only? =
Yes

== Screenshots ==
1. The download item display shortcode in action with the fancy 1 template.
2. The download item display shortcode in action with the fancy 2 template.
3. The Downloads menu in the WordPress admin dashboard.
4. The download item add/edit page in the WordPress admin dashboard.

== Changelog ==

= WIP 4.1.8 =
- The [sdm_download_counter] shortcode no longer shows the download count of a download item that isn't available to the visitor (such as a draft or private item), or of an ID that isn't a download item.
- Download passwords are now compared exactly as entered. Passwords that contain quotes or backslashes now work.
- Files sent by the plugin (PHP dispatch and Enhanced File Protection) now use "no-store" caching headers, so they aren't stored by shared caches such as Nginx, Varnish or a CDN.
- Refused downloads now return the correct HTTP status code instead of 500: 403 for a missing or incorrect password, a visitor who isn't logged in, an item that isn't available to the visitor, or access refused by Simple Membership or WP eMember; 404 for an incorrect download item ID.
- The Downloads column of the admin downloads list now includes the item's count offset, with the number of logged downloads shown beside it.
- The Stats page now has a category filter (child categories are included). With a category selected, the Top Downloads tab lists all of its items, including those without downloads in the date range.
- The Stats page now has an "Export to CSV" button that exports the total downloads of each item for the selected date range, category and download IDs.
- The CSV files exported from the Logs page (the Export tab and the "Export Logs" button) now show accented and other non-English characters correctly in Excel.

= 4.1.7 =
- Fixed missing country names in the download logs. The country lookup now uses ipwho.is over HTTPS (so the visitor's IP address is no longer sent unencrypted), caches results, is only done for downloads that are logged, skips private and local network IP addresses, logs failures to the debug log, and can be customized with the "sdm_ip_info" filter.
- The values shown in the download logs table (such as the country, user agent and referrer) are now escaped.
- The logs table search now treats "%" and "_" as normal characters and works with search terms that contain quotes.
- The reCAPTCHA verification no longer causes a PHP fatal error when Google's verification service can't be reached. The verification request now sends the keys correctly encoded.
- The [sdm_search_form] shortcode now uses a prepared database query, finds search terms that contain quotes, and escapes the search results. Fixed a PHP warning for items without a description.
- The CSV export of the download logs now has the missing "User Agent" column name, and values that could be read as spreadsheet formulas are now made safe. Both the start date and the end date of the export are now validated.
- Fixed the total download count ([sdm_download_counter id="all"]) so it includes the count offsets of all download items, and made it faster on sites with a lot of download logs.
- Fixed a PHP fatal error with the [sdm_download] and [sdm_show_all_dl] shortcodes when they are used without any attributes on WordPress 6.0 to 6.4 with PHP 8.
- Fixed a PHP fatal error when the [sdm_download_categories] shortcode is used more than once on the same page.
- Fixed the error message for a download item without a file URL being shown outside the error page.
- The category names and links in the [sdm_download_categories_list] shortcode and the Terms and Conditions page link are now escaped.
- Fixed the "open in a new window" option for download buttons with reCAPTCHA.

= 4.1.6 =
- Fixed a path traversal issue where a crafted "Downloadable File" URL containing "../" could be used to download files from outside the intended folder. The file path is now validated to stay inside the expected folder, and such URLs can no longer be saved. PHP-type file extensions are now always blocked from PHP dispatch.
- The export logs feature now checks the user's permission, only accepts valid sort columns, and no longer shows database error messages in the browser.

= 4.1.5 =
- The debug log file is now stored in the plugin's "logs" folder, which is protected from direct web access, and its file name has a random prefix that is unique to each site.

= 4.1.4 =
- The [sdm_popular_downloads] shortcode now only lists published download items (unless the "Allow downloads of unpublished items" option is enabled), so it no longer shows private or draft items to visitors. Thanks to Zackary Loevseth for reporting this.

= 4.1.3 =
- The [sdm_show_download_info] shortcode now applies the same availability check as the download button shortcode, so it no longer shows details of private, draft or unpublished download items to users who can't access them.
- The "download_url" option of the [sdm_show_download_info] shortcode now returns the standard download link (instead of the direct file URL) for items that are password protected, restricted to logged-in users, or that require reCAPTCHA or Terms and Conditions. Thanks to WellKnown for reporting this.

= 4.1.2 =
- Improved the Enhanced File Protection .htaccess rules for compatibility with LiteSpeed/OpenLiteSpeed and Apache 2.4 servers. Existing default .htaccess files are upgraded automatically.

= 4.1.1 =
- Performance improvement by using COUNT queries instead of fetching full rows where download counts were needed.
- Improved database query security by using prepared statements for the unique IP check during download logging.

= 4.1.0 =
- Fixed a PHP 8.2+ deprecation warning by updating legacy parameter handling for better forward compatibility.
- Updated Gutenberg block compatibility for WordPress 7.1.

= 4.0.9 =
- Added a new settings option 'Allow Downloads of Unpublished Items' that the admin can use to allow downloading of unpublished download items.
- Added a new filter hook 'sdm_is_download_item_viewable' to allow developers to modify/customize the download item viewability check.

= 4.0.8 =
- Added checks/guards so unpublished items cannot be downloaded via direct link.

= 4.0.7 =
- The 'Export Logs' option now works with the 'Admin Dashboard Access Control' feature.

= 4.0.6 =
- Added output escaping functions to the fancy display templates.

= 4.0.5 =
- Added output escaping functions to the 'sdm_show_download_info' shortcode.

= 4.0.4 =
- Added a new parameter 'search_button_text' to the 'sdm_search_form' shortcode. This parameter allows you to set the text of the search button in the search form.
- The 'button_text' parameter of the search shortcode can be used with the fancy templates to set the download button text in the search results.

= 4.0.3 =
- Added filtering by Download ID option to the stats menu.

= 4.0.2 =
- Added help text in the Advanced settings to mention that we have Cloudflare Turnstile CAPTCHA support now.
- Fixed an issue where the custom 'Button Text' field value from the download edit page was not being applied correctly when using the category shortcode.

= 4.0.1 =
- Added a new filter hook 'sdm_load_template_files' to allow developers to modify/customize the fancy display templates.
- Improved the new template loading code structure to make it easier to copy and modify templates.

= 4.0.0 =
- Added functionality to override the template by using a custom template file in the active theme's folder.
- Amazon bot filter added to the bot detection function.
- Added a filter hook 'sdm_get_ip_address' to allow modification of the detected IP address.
- Category shortcode output for fancy 0 has been moved into a dedicated function.
- Added {ip_address} email merge tag to the email notification addon.
- Added a new filter hook 'sdm_download_window_target' to allow customization of the download link's window target.

= 3.9.35 =
- Added output escaping to a parameter in the sdm_download_link shortcode.

= 3.9.34 =
- Enhanced security by adding proper sanitization and escaping to the sort order and orderBy parameters in the export logs feature.

= 3.9.33 =
- Added escaping to the download thumbnail field for better security.

= 3.9.32 =
- Readme file updated to fix the formatting of some sections.
- Added Hebrew translation to the plugin.
- Download via direct link feature is now compatible with the various CAPTCHA options.

= 3.9.31 =
- Cloudflare Turnstile CAPTCHA support added. View the [Cloudflare Turnstile CAPTCHA documentation](https://simple-download-monitor.com/using-cloudflare-turnstile-captcha-with-the-simple-download-monitor/) for more details.
- Updated the ip address retrieval method for better server compatibility.
- Added a new filter hook 'sdm_ip_address_header_order' to allow customization of the order of the IP address header.

= 3.9.30 =
- The Google reCAPTCHA v3 feature is now also available for single download posts.

= 3.9.29 =
- Added Google reCaptcha v3 support. It can be enabled from the advanced settings menu of the plugin.
- Added a new filter hook 'sdm_download_button_text_filter' to allow customization of the download button text via custom code.
- Added a new filter hook 'sdm_shortcode_meta_box_content' to allow addons to add content to the shortcode meta box.
- Added a new filter hook 'sdm_before_download_button' to allow addons to add content before the download button.
- Added a new action hook 'sdm_download_via_direct_post' to allow addons to do tasks when download request via direct post is received.
- Added hooks that will allow us to add support for Cloudflare Turnstile in the future.

= 3.9.28 =
- Fixed a minor issue in the newly added admin-side JavaScript code for the logs export feature.
- Updated the translation POT file.

= 3.9.27 =
- Added a search field to the logs table, enabling users to search for specific log entries.
- Introduced an option to export logs to a CSV file.
- Removed a PHP warning from the 'pass_text' request parameter for password protected downloads.
- Added integration with the WP eMember plugin's access control to allow downloads to be restricted to members only.
- Download process request is now handled using the 'wp' hook.

= 3.9.26 =
- The update for excluding hidden attachment media queries will not occur if the enhanced file protection feature is disabled.
- When using the 'pre_get_posts' hook, it will now check if another plugin has already modified the query and if so, it will append to it.
- Removed the trailing slash from the download URL in the download now button shortcode to prevent double slashes in the URL. Thanks to @expforex for pointing this out.
- Renamed a function to add the 'sdm' keyword to prevent a potential conflict with another plugin.
- Added an isset check to remove a PHP notice in the download count shortcode.
- Added sanitization to the row_id variable in the log entry delete function.

= 3.9.25 =
- New [Enhanced File Protection](https://simple-download-monitor.com/enhanced-file-protection-securing-your-downloads/) feature added.
- Thumbnails in the Downloads menu's admin interface will no longer appear squished.
- Added an isset check for the "download_id" variable in the download request handler.
- Fixed $id variable not defined warning in category shortcode.
- Thumbnails in the Downloads menu's admin interface will no longer appear squished.
- Minor CSS improvements to the information box for better readability.

= 3.9.24 =
- New settings added to allow the admin to specify if other WP User roles can view the plugin's admin dashboard.
- Added a new shortcode parameter (more_detail_url) that can bused to show a link below the description section of the fancy 1 and 2 templates.
- The 'more details' Shortcode usage example is available in the [documentation here](https://simple-download-monitor.com/miscellaneous-shortcodes-and-shortcode-parameters/#showing-a-more-details-link)
- Fixed an issue with the single entry log delete function.
- Fixed the custom download button text issue with the fancy 1 & 2 templates.
- Fixed an issue with the specific items logs menu now showing correctly.
- Bulk delete issue fixed in specific item logs tab.
- Logs menu tittle has been moved above to the menu tabs.

= 3.9.23 =
- Improved the [sdm_download_counter id="ALL"] shortcode's query parameter handling.
- Download button text for category shortcode fixed.
- New stats tab added to display top users by download count.
- Download template 2 display fixed for block themes.

= 3.9.22 =
- Removed one of the newly added filter hooks.

= 3.9.21 =
- Compatibility improvement - Updated the newly added title sanitization to check if the post id is present to improve compatibility with some themes.

= 3.9.20 =
- Allow WP audio shortcode to also work in the template 1 description field.
- New window feature now works with fancy 0 template with the shortcode.
- Added a new filter hook to allow customization of the single download post title.
- Added sanitization to the SDM post type title.
- Added the 'Direct Download URL without Tracking Count (Ignore Logging)' option to the download edit page.

= 3.9.19 =
- The audio player shortcode can be used in template 1 download display shortcode.

= 3.9.18 =
- New URL query parameter "sdm_ignore_logging" added to ignore download logging and counting for direct download link.
- SDM block editor's sidebar styling issue fixed.
- Updated the download query argument value from 'smd_process_download' to 'sdm_process_download' to match the plugin's slug. The old query arg will continue to work for backwards compatibility.

= 3.9.17 =
- Block inserter for download item updated for WP 6.2.

= 3.9.16 =
- Added the fancy 1 shortcode in the "Shortcodes" section of the download configuration interface (for easy copy and paste).
- Updated link to the documentation.
- Added "alt" tag to the item thumbnail image.
- Fix for Stored XSS in the Logs menu.
- The thumbnail alt filters now also passes the download ID as an argument.
- Removed a PHP notice related to PHP8.

= 3.9.15 =
- Fixed an issue with the "Quick Edit" link in the downloads menu hanging.
- Added a new utility function in the debug logging class.

= 3.9.14 =
- Get download by date query has been updated.
- Added filters for categories and tags to change the slug (or other parameters). Thanks to @cfoellmann.
- Added a filter to the fancy2 shortcode output so it can be customized.
- Added a filter to the fancy1 shortcode output so it can be customized.

Full changelog available [at change-log-of-old-versions.txt](https://plugins.svn.wordpress.org/simple-download-monitor/trunk/change-log-of-old-versions.txt)

== Upgrade Notice ==

Download monitor 2.0 uses a completely new architecture (it is much simpler and user friendly) for configuring and monitoring downloads. Read the usage section to understand how it works.
