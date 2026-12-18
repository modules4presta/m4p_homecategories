# Home Catalogue for PrestaShop 8 & 9

**The catalogue departments on the home page – every department with a thumbnail and its subcategories, so a visitor reaches the right shelf in one click.**

> **Meta description (155 chars):** PrestaShop home page catalogue: departments with thumbnails, subcategory links and product counts on phones. Free, MIT.

---

## Why the catalogue on the home page matters for your store

A shop with a wide range loses visitors who cannot see at once what it sells. A menu hides the
departments behind a click, and a few hand-picked tiles on the home page get out of date with every
change in the catalogue.

A section built from the category tree itself always shows the current departments and their
subcategories, without editing the home page.

- **Always current** – the departments come from the category tree, in its order
- **One click to the shelf** – each department lists its subcategories as links
- **Made for phones** – a compact list with the product count of each department

## What the module does

The module adds a section to `displayHome` that lists the active subcategories of one parent
category as departments: its image as a thumbnail, its name and its active subcategories as links,
under a title and a link to the whole catalogue set per language.
It reads the catalogue and does not change it.

### Key features

- **Departments** – the active subcategories of the chosen parent, in their catalogue order, in three columns (two on tablets)
- **Choice** – a tree of the departments and their subcategories; any of them can be left out
- **Thumbnail** – the category image in the smallest square category image type of the shop that is at least 160 px wide; a department without an image shows an empty frame
- **Phones** – a disclosure list with the product count of each department ("3 products") and an "Everything in this department" link; the first department is open
- **Base layout** – `views/css/front.css`, loaded on the home page only

### Empty categories, uninstalling

A department with no active subcategories shows its name and thumbnail only. Uninstalling the
module deletes its settings; the catalogue stays as it was.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.4+ |
| Requirements | none |
| Multistore | The settings are saved in the shop context of the back office |
| Themes | Works with any theme – a template and a base layout ship in the module; style the `.m4p-hc__*` classes to match the theme |

The module performs no core overrides and adds no database tables; its settings are rows in
`configuration` named `M4P_HC_*`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**, choose the parent category and the departments to show.
3. In **Design → Positions → displayHome** place the module where the section belongs.

After installation the parent category is the home category of the shop, so its top-level
categories become the departments.

## Configuration options

The page opens with the module state: whether the section shows on the home page, how many departments it shows
and how many of them have a photo.

| Tab | Setting | Description |
|---|---|---|
| Departments | **Parent category** | Its subcategories become the departments. Usually the home category of the shop. |
| Departments | **Departments and subcategories on the home page** | A tree to tick what shows; an unticked department leaves with its subcategories, a new category shows until it is unticked. |
| Heading | **Title** | Per language; empty: no title. |
| Heading | **Text of the link to the whole catalogue** | Per language; the link leads to the parent category; empty: no link. |

## Frequently asked questions

**Do I have to update the section when the catalogue changes?**
No. The departments and their subcategories are read from the category tree on every page view.

**Where does the thumbnail come from?**
From the category image set in **Catalog → Categories**.

**Can I undo the installation?**
Yes. Uninstalling deletes the module settings; categories and images are not touched.

---

**Keywords:** PrestaShop home page categories, category tiles, catalogue departments, subcategory links, PrestaShop home page module

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
