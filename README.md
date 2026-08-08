# Authors List for Joomla

A component that keeps a directory of article authors and publishes their bibliographies, plus
a companion content plugin that renders an author block underneath each article.

It is a modern rewrite of the abandoned `com_authorlist`, targeting Joomla 6 and adding what
the original never had: an article-to-author mapping table, so an article can carry more than
one author.

## Contents

| Directory | Extension | Element |
|---|---|---|
| `com_authorslist/` | Component (site + administrator) | `com_authorslist` |
| `plg_content_authorslist/` | Content plugin | `authorslist` |

Namespaces: `Drozdovsky\Component\Authorslist` and `Drozdovsky\Plugin\Content\Authorslist`.

## Requirements

- Joomla 6
- MySQL 8 / MariaDB with `utf8mb4`
- No third-party libraries, CDNs or trackers

## What it does

**Component, administrator side.** A list view with search, filters, ordering, batch
processing and an empty state; an edit form for one author. An author record holds a link to a
Joomla user account (optional), a name used when there is no account, a SEF alias, a separate
display name, an image, a description, plus the usual publishing, access, language, ordering
and metadata columns. Access is governed by `access.xml`, so per-author permissions work the
way they do in core.

**Component, site side.** Two views, each with a table layout and a blog layout:

- `authors` — publications of every author, with a picker to jump to one of them
- `author` — publications of a single author

Article lists are built from the mapping table, never from `#__content.created_by`. The SEF
router keeps the historic URL shapes alive: `/<menu>/929:some-alias`, `/<menu>/929-some-alias`
and a bare id all resolve to the same page, because the router reads the leading integer
instead of matching the alias.

**Content plugin.** After the article body it renders an "about the author" block and a list
of the author's other articles, and it can turn the byline into a link to the author page.
Which categories the "more articles" list draws from is a parameter, as are the block
toggles, the description length limit and the number of items.

## Database

Two tables are created on install and dropped on uninstall:

- `#__authorslist` — the author profile
- `#__authorslist_article_map` — `(article_id, author_id, role, ordering)`, the many-to-many
  link that makes co-authorship possible

The `role` column is stored but not yet interpreted; an interface for assigning several
authors to one article is the next piece of work.

## Installation

Each extension installs as an ordinary Joomla package. Build one by zipping the *contents* of
its directory, so that the manifest ends up at the root of the archive:

```
cd com_authorslist && zip -r ../com_authorslist.zip .
cd plg_content_authorslist && zip -r ../plg_content_authorslist.zip .
```

Then install the resulting file through **System → Install → Extensions → Upload Package
File**, or from the command line:

```
php cli/joomla.php extension:install --path=/path/to/com_authorslist.zip
```

Install the component first — the plugin reads its tables. Enable the plugin afterwards under
**System → Plugins**.

## Languages

Shipped with `en-GB` (primary) and `ru-RU`. All strings go through language keys; nothing is
hardcoded in the templates.

## Conventions

The code follows the Joomla Coding Standards (PSR-12, four spaces). Every PHP file opens with
`defined('_JEXEC') or die;` and a GPL header, all table names use the `#__` prefix, and the
uninstall SQL removes everything the install SQL created.

## Licence

GNU General Public License version 2 or later. See [LICENSE](LICENSE).

Copyright (C) 2026 Boris Drozdovsky.
