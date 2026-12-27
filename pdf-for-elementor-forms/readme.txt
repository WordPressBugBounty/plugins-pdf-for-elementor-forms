
=== PDF for Elementor Forms + Drag And Drop Template Builder ===
Contributors: addonsorg
Tags: pdf elementor, elementor form pdf, elementor pdf, elementor forms pdf, pdf builder, pdf generator
Requires at least: 2.0
Tested up to: 7.2
Stable tag: 7.2.2
Requires PHP: 7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html


== Description ==

PDF Builder for Elementor Forms helps you create custom PDF documents from Elementor Form submissions using a powerful drag-and-drop template builder.

Generate certificates, quotes, contracts, reports, invoices, tickets, and other PDF documents without coding.

Automatically attach generated PDFs to Elementor Form email notifications, allow users to download PDFs after submission, and fully customize your PDF layouts using dynamic form data.


[youtube https://www.youtube.com/watch?v=ChGs3ILoGcI]

== Why Choose PDF Builder for Elementor Forms? ==

* Drag-and-drop PDF builder
* No coding required
* Dynamic Elementor Form field data
* Attach PDFs to email notifications
* Download PDFs after form submission
* Conditional logic support
* QR codes and barcodes
* Multiple PDF templates per form
* Multilingual and RTL ready

**DEMO**: [View Live Demo](https://pdf.add-ons.org/elementor-forms/)
**UPGRADE TO PRO**: [Get Advanced Features](https://add-ons.org/plugin/elementor-form-pdf-generator-attachment/)
**DOCUMENTATION**: [Step-by-step Guide](https://pdf.add-ons.org/document/)


== Key Features ==

=== Drag and Drop PDF Builder ===

Design custom PDF templates using an intuitive drag-and-drop editor.

=== Dynamic Form Data ===

Insert Elementor Form field values dynamically into your PDF documents.

=== Conditional Logic ===

Show or hide PDF content and control when PDF documents are generated.

=== Multiple PDFs Per Form ===

Generate multiple PDF documents from a single form submission.

=== Download PDF Files ===

View, download, and manage generated PDF documents directly from your website.

=== QR Codes & Barcodes ===

Generate dynamic QR codes and barcodes using form submission data for certificates, tickets, reports, and other PDF documents.

=== Email PDF Attachments ===

Automatically attach generated PDF documents to Elementor Form email notifications and send them to users or administrators.

=== Repeater Field Support ===

Generate PDF documents using data collected from Elementor Repeater fields.

=== Shortcodes and Merge Tags ===

Generate PDF download links using shortcodes and merge tags.

=== Smart Real-Time Preview ===

Preview your PDF templates instantly while editing.

=== Page Break Support ===

Insert page breaks and organize content across multiple PDF pages.

=== Custom PDF Paper Sizes ===

Create PDF templates using custom paper sizes.

=== Additional Fonts ===

Upload and use custom fonts to match your brand identity.

=== Multilingual Support ===

Generate PDFs in multiple languages, including RTL languages.

=== Privacy and Security ===

PDF documents are generated directly on your server without third-party services.

=== Unlimited Use, No Restrictions ===

Create and generate as many PDF documents as needed without usage limits.

== Popular Use Cases ==

=== Certificates ===

Automatically generate personalized certificates after form submission.

=== Quotes & Estimates ===

Create professional PDF quotations and send them directly to customers.

=== Contracts & Agreements ===

Generate contracts using submitted form data and attach them to email notifications.

=== Event Tickets ===

Create downloadable tickets with QR codes and attendee information.

=== Reports & Summaries ===

Convert form submissions into structured PDF reports.

=== Application Forms ===

Generate printable PDF copies of submitted applications and registrations.

=== Invoice & Billing Documents ===

Create professional invoice-style PDF documents and automatically send them to customers after form submission.

=== Checkout & WooCommerce Ready ===

Works perfectly with Elementor Forms used in custom checkout flows, registration pages, and post-purchase thank-you pages.

== Upgrade to Pro ==

* **Advanced Table Customization** – Create complex, styled tables for orders, reports, and lists.
* **QR Codes & Barcodes** – Generate dynamic QR codes and barcodes using form data.
* **Watermarks** – Protect documents with custom text or image watermarks.
* **Headers & Footers** – Add branding, page numbers, and document metadata.
* **Dropbox Integration** – Automatically save generated PDFs to Dropbox.
* **Conditional Logic Rules** - Control when PDFs are generated and what content is displayed.
* **Priority Support & Updates** – One year of dedicated technical support and updates.


== Installation ==

1. Log in to your WordPress Dashboard.
2. Go to **Plugins** > **Add New**.
3. Search for "PDF for Elementor Forms".
4. Click **Install Now** and then **Activate**.
5. Navigate to **PDF Templates** in your sidebar to start building your first template!

== Frequently Asked Questions ==

= Does it work with the free version of Elementor? =
Yes. The plugin works with Elementor Forms, which is available in Elementor Pro.

= Can I attach the PDF to emails? =
Absolutely. Within the Elementor Form actions, add "PDF" to Actions After Submit, choose a template and turn on "Attach PDF in email".

= Are there any limits on the number of PDFs? =
No. You can create unlimited templates and generate as many PDFs as your server can handle.

= Does it support RTL languages? =
Yes, the plugin fully supports RTL scripts like Hebrew and Arabic.

== Screenshots ==

1. Visual Drag & Drop PDF Template Builder.
2. Dynamic merge tags and element styling.
3. Elementor Form Action integration for PDF generation.
4. Auto-attached PDF in customer email notifications.

== Changelog ==
= 7.2.2 =
- Fixed: With "Do not save PDFs on the server" turned on and an empty "PDF storage folder", the clean-up could delete other files in the uploads folder. The clean-up now only deletes PDF files the plugin has just created, never the uploads folder itself, and an empty folder setting falls back to pdfs/downloads.
- Security: Shortcodes typed by a visitor into a form field are printed as text in the PDF and are no longer run.
- Security: The PDF link of [pdf_download] and "Redirect Download PDF" now belongs to the visitor who sent the form. Before, visitors who submitted at the same time could get each other's PDF.
- Security: Loading form entries in the template builder now checks a nonce and the user's permission.
- Fixed: Forms with several PDFs now save every PDF link in Elementor Submissions, not only the last one.
- Fixed: "List of attached emails" is checked for each PDF on its own, ignores upper and lower case, and works with several recipients.
- Fixed: "PDF 9" shared its settings with "PDF 3".
- Fixed: The plugin no longer turns all plain text emails of the site into HTML emails.
- Fixed: An empty barcode field stopped the form with an error, and QR codes with several lines, quotes or & were not encoded correctly.
- Fixed: The setup window finds forms inside nested containers, and an empty condition no longer hides content.
- Fixed: The highlighted entry of the Shortcodes menu in the builder is readable again.
- Fixed: PHP deprecation warnings in the QR code library.
- Added: [pdf_download number="1"] links to a certain PDF when a form creates more than one.
- Updated: Tutorial video.

= 7.2.1 =
- Updated: mPDF library to 8.3.2 (PHP 8.4 and 8.5 support, upstream bug fixes).
- Security: Hardened PDF generation against PHP object injection (arbitrary file deletion): the mPDF object marker is stripped from rendered HTML, mPDF unserialize() calls forbid objects, and the HTML parser re-encodes decoded text.
- Security: Fixed a stored cross-site scripting issue in the template builder. PDF templates can now only be created and edited by users who can edit other users' posts (Editor, Administrator) instead of Contributors, template data is sanitized on save, and the builder escapes template values before rendering them.
- Security: Template reset and HTML export requests now check that the user can edit that template.
- Security: The [yeepdf_images] shortcode escapes image URLs, accepts only numeric sizes, and no longer downloads PDFs from other hosts.

= 7.2.0 =
- Added: Fixed name conflicts "qrstr" class

= 7.1.0 =
- Added: PDF Embed element in the PDF Builder

= 7.0.1 =
UPDATED Important PHP: support php 8.0 and min php 7.0

= 7.0.0 =
- NEW: Refactored engine for faster PDF rendering.
- IMPROVED: Enhanced UI for the Drag & Drop editor.
- UPDATED: Optimized readme for SEO and user clarity.

= 6.5.2 =
- Fixed: Textarea and Radio input rendering issues.

= 6.5.1 =
- Security: Fixed potential PHP Object Injection vulnerability.

= 6.3.1 =
- Added: Select emails to attach to the email.

= 6.2.0 =
- Added:  Installation wizard template

= 6.0.0 =
- Added: Font awesome ( [yeepdf_fontawesome unicode='f2b4'] use Unicode ) https://fontawesome.com/search?o=r&ic=free&s=regular&ip=classic

= 5.9.1 =
- Fixed: Edit table
- Added: Hook change format input

= 5.5.1 =
- Fixed: Line breaks Textarea

= 5.3.0 =
- Added: Rotate text
- Fixed: Background
- Fixed: Broken Access Control

= 5.2.0 =
- Added: Save PDF to Dropbox
- Fixed: Background transparent
- Fixed: Custom size

= 5.1.0 =
- Added: Preview entry in editor

= 4.9.0 =
- Fixed: Check class_exists('Yeekitqrcode')
- Added: Hook yeepdf_format_br
- Added: Show preview entry in enditor

= 4.8.1 =
Fixed: Do not save PDFs on the server

= 4.5.1 =
- Added: hook attached recipient list

= 4.5.0 =
- Fixed: columns

= 4.4.1 =
- Added: Action redirect download PDF after submission

= 4.4.0 =
- Fixed: Do not save PDFs on the server
- Added: Secure the folder for downloading PDFs

= 4.3.0 =
- Added: Random number shortcode

= 4.2.2 =
- Fixed: Default Font
- Added: Do not save PDFs on the server 

= 4.1.0 =
- Fixed: Save Barcode, QRCode
- Fixed: Show all forms

= 3.9.0 =
- Added: Width Height 100% or Auto or px

= 3.8.0 =
- Fixed: Conditional logic
- Fixed: Option Header Footer

= 3.7.0 =
- Added: Active Form

= 3.6.7 =
- Fixed: Current date languages

= 3.6.6.1 =
- Change: Style Break page

= 3.6.5.1 =
- Fixed: Signature field

= 3.5.0 =
- Added: Update performance
- Added: Element table

= 3.0.0 =
- Fixed: Fixed: Major update (version < 3.0.0 not updated);

= 2.3.3 =
- Fixed: File name ASCII 

= 2.3.0.0 =
- Fixed: QRCode and Barcode

= 2.2.9.2 =
- Fixed: add attach upload field

= 2.2.9 =
- Added: 7 columns
- Added: Not contains Conditional logic

= 2.2.8 =
- Added: Conditional logic create PDF
- Added: Settings remove id name
- Added: Maximun 10 files PDF

= 2.2.7.1 =
- Added: 5 + 6 columns
- Fixed: Backend Icon
- Fixed: Conditional Logics

= 2.2.6 =
- Compatible with WordPress 6.5

= 2.2.5 =
- Add shortcode download pdf [pdf_download]

= 2.2.0 =
- Big Update