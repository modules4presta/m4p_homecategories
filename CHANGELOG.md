# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [2.1.0] - 2026-12-15

### Added

- The section title and the text of the link to the whole catalogue are set per language; empty hides them.
- A tree of departments and their subcategories chooses what the section shows; a new category shows until it is
  unticked.

### Changed

- New settings page: module header with state tiles (section shown, departments, departments with a photo),
  Departments and Heading tabs, and a save bar that counts changed fields.

## [2.0.4] - 2026-11-27

### Added

- With the m4p_core module 1.25.0 or later, a department image size the shop has not generated yet (for example
  after enabling a theme with its own image types) is generated on the first view of the home page.

## [2.0.3] - 2026-11-26

### Added

- Home page section on `displayHome` with the catalogue departments: every active subcategory of one parent
  category (setting "Parent category", by default the shop's home category), with its active subcategories
  as links, in three columns (two on tablets).
- Department image: the category thumbnail, or the category cover without one, in the smallest square
  category image type of the shop at least 160 px wide, so it stays sharp at 88 px on 2x screens. When the
  shop generates WebP thumbnails, the image comes as WebP with the JPEG as the fallback.
- On phones the departments are a disclosure list with the product count of each department and an
  "Everything in this department" link; the first one is open.
- Base layout in `views/css/front.css`, loaded on the home page only; a theme restyles the `.m4p-hc__*` classes.
- English and Polish catalogues.
