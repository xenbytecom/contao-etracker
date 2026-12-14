# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/lang/de/spec/v2.0.0.html).

## [1.1.1]

### Security
- fixed stored XSS: values of etracker events (CSS selector, category, action, type and custom object text) were written into inline scripts without JavaScript escaping. Exploitation requires back-end access to the event settings. Thanks to @kta1kri for reporting
- fixed stored XSS: page names, areas and the form conversion name were escaped for HTML instead of JavaScript within the tracking code
- the tracking domain must be a valid host name; invalid values stored before are ignored

### Added
- Contao 6.0 compatibility

### Fixed
- cross device tracking did not work
- event objects like text content, href or title were sent as JavaScript source code instead of the value of the clicked element
- event objects were read from the clicked child element instead of the element matched by the selector
- logout events offered object types based on a clicked element, which does not exist for logouts

## [1.1.0]

### Fixed
- missing tracking code in modern Twig layouts (thanks to @zoglo)
- error in getNonce() when the root page could not be determined from the URL
- MySQL compatibility: changed field type from text to varchar, as TEXT columns cannot have DEFAULT values (thanks to @zoglo)

### Breaking Changes
- dropped support for Contao 5.4, 5.5 and 5.6

## [1.0.0]

### Breaking Changes
- dropped support for Contao < 5.3
- dropped support for PHP < 8.2

### Added
- official support for Contao 5.5 and newer
- support for nested fieldsets for section name in form tracking
- Tracking for logins, failed logins, logouts and registrations
- additional types of event object types
- custom text value for event object 
- disable etracker for unpublished pages by default (can be changed in root page settings)

### Changed
- event object types of event templates can be changed
- moved javascript content from etracker_search_code and etracker_events templates direct into the listener
- bundles form events for visible fields to reduce the number of hits

### Removed
- etracker optimiser setting (not used by etracker anymore)
- disabling of loading etracker integrated jQuery (etracker does not load jQuery anymore)

### Fixed
- errors due to missing variables in etracker_head_code template

## [0.5.5]

### Fixed

- empty et_proxy_redirect
- backend user were not determined for debug mode
- default values for events overwrites custom values, even without chaning the event template
- custom event caused a JavaScript syntax error

## [0.5.4]

- Too short field length for domain in settings
- Missing variable for custom domains

## [0.5.3]

### Fixed

- Error when getRootPage don't find a result

## [0.5.2]

### Changed

- display category and action in event tracking list
- update default values of event tracking on every change of the template selection in Contao 5.0 and newer
- updated english translations

### Fixed

- default values for event tracking were not saved correctly to the database in Contao 4.13

## [0.5.1]

### Fixed

- optout template caused error in Contao 4.13

## [0.5.0]

### Added

- event tracking configuration with default templates
- support for 401, 403, 404 and 503 error pages
- support for multiple forms on one page

### Changed

- renamed templates to avoid listing as analytics templates in layout configuration
- hides etracker settings if etracker is disabled at root level
- replaced mod_search template and use etracker_search_code in ParseTemplateListener instead
- ignoring invisible form fields in form tracking
- outsourced form tracking into external js file
- moved more params logic from listener into template file
- recognize only forms and fields as soon as they get visible on screen

### Fixed

- recognize overwriting et_areas

## [0.4.3]

### Fixed

- Fixed form field configuration

## [0.4.2]

### Changed

- etracker account key is now marked as mandatory

### Fixed

- umlauts in tracking code (pagetitle, areas, ...)
- missing CSP nonce for versions before contao 5.13

## [0.4.0]

### Added

- Search result campaign tracking
- Opt out module

### Changed

- Moved templates
- Replaced FrontendModule with ContentElement
- Using parseTemplate hook instead of customizeSearch for search result tracking
- fields for search result tracking are mandatory

### Fixed

- Using _etrackerOnReady for events in form tracking
- removed unnecessary config which caused problems with the content module

## [0.3.0]

### Added

- JavaScript for optout
- Contao 4.13 compatibility

### Changed

- Using Nelmio csp listener for nonce generation for versions before contao 5.3
- Using Contao csp listener for nonce generation for Contao 5.3 and newer
- Nonce generation in Contao 5.3 only if CSP is activated

### Removed

- Optout ContentElement (FrontendModule is a better option, but not finished) 
- etrackerTLD field for Frontendmodule

## [0.2.3]

### Changed

- Read HtmlHeadBag to detect the correct page name of news, events etc.

## [0.2.2]

### Fixed

- Fixed using root pagename for areas
- Fixed error when $_SESSION is not set

## [0.2.1]

### Changed

- Re-Added CSP nonce, because CSP nonce wasn't added to the code. With this change, the plugin is currently only compatible with Contao 5.3

## [0.2.0]

### Changed

- Renamed database columns (not critical, as the extension is not yet in use)

### Fixed

- Fixed form tracking
- Recognize section name in form tracking

## [0.1.1]

### Fixed

- Removed CSP nonce in twig templates, because of compatibility problems with Contao 5.3. No workaround necessary, because of native CSP support in Contao 5.3

## [0.1.0]

### Added

- Initial preview release
