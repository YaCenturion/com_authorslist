# com_authorslist — developer notes

Joomla 6 component that gives articles named authors with their own public pages, plus a
content plugin that renders the author block under an article and turns the byline into a link.
Written as a modern replacement for `com_authorlist`
(github.com/jesusvargasgarita/authorlist, abandoned around 2017), and intended for publication
in the **Joomla Extensions Directory**.

Public repository: **github.com/YaCenturion/com_authorslist**.

## Identity — fixed, do not rename

| | |
|---|---|
| Component element | `com_authorslist` |
| Plugin element | `authorslist`, group `content` |
| Namespace | `Drozdovsky\Component\Authorslist` |
| Author | Boris Drozdovsky |
| Licence | GPL v2 or later |
| Version | 1.0.0 |

## Layout

```
com_authorslist/            component sources (admin/, site/, media/, com_authorslist.xml)
plg_content_authorslist/    the companion content plugin
LICENSE  README.md  .gitignore  .gitattributes
```

The working copy **is** the source that gets packaged, so there is no second copy to drift.
`_build_zip.php` and any `_x_*` file are excluded from the repository: they hardcode the
migration sandbox's paths (`/opt/extensions`) and belong to that sandbox, not to the extension.

The empty `tpl_rladoga/` directory and `tpl_rladoga.zip` next to the sources are leftovers of an
abandoned hand-written template. They are not in git and are not part of this extension.

## Building and installing

```
bash build_and_install.sh        # from E:/Projects/RL_J3_J6/
```

`extension:install --path=` needs a ZIP **file**, not a directory, so the wrapper first builds
`com_authorslist.zip` with PHP's `ZipArchive` inside the `rl-j6` container — there is no `zip`
binary on the Windows host — and installs that.

**Never hand-copy the sources into a site.** Always install through the built package, so the
manifest is exercised for real. That is exactly what a JED reviewer does.

The Joomla CLI runs as root and leaves root-owned `administrator/cache/language` behind, after
which the admin panel 500s for `www-data`. `build_and_install.sh` chowns them back; do the same
by hand after any other CLI command that writes cache.

## How it works

**Schema.** `#__authorslist` holds the profile — `user_id`, `name` (fallback when `user_id` is
0), `alias`, `display_name`, `image`, `description`, `published`, `access`, `featured`,
`language`, `ordering`, `params`, metadata, `asset_id`, audit columns.

`#__authorslist_article_map` is the part the original never had: a many-to-many table
(`article_id`, `author_id`, `role` default `author`, `ordering`). Every article listing in this
component reads from the map, **never** from `#__content.created_by` — that is the whole point
of the rewrite. The legacy component had no link table at all and filtered on `created_by`
directly.

**Two site views.** `authors` (all authors' publications) and `author` (one author), each with a
table layout and a blog layout, sharing JLayouts under `site/layouts/authorslist/`.

**The plugin** renders «Об авторе» (`.plg_al_about`) and «Больше статей от этого автора»
(`.plg_al_more`) after the article body, and rewrites `$item->author` into an `<a>` so that every
com_content listing links the author name.

## Traps — each one was a real bug

**The routing parent must be a `view=authors` menu item.** A menu item keyed to one specific
author (`view=author&id=0`) cannot act as the routing parent for the others: all author pages
then fall through to `/component/authorslist/author/...` instead of the menu item's path. This
is general Joomla routing behaviour, not a quirk of this component.

**`Router::getAuthorId()` takes the leading integer**, which is what makes
`/spisok-publikatsij/929:krestovskij-most` (the J3 form), `/spisok-publikatsij/929-krestovskij-most`
and a bare id all resolve to the same author. Do not "simplify" it into an alias lookup — URL
continuity with the old site depends on it.

**The byline guard is deliberately wider than the blocks' guard.** `isBylineContext()` accepts
any `com_content.*` context on the site in HTML format; `isEligible()` — used by the «Об авторе»
and «Больше статей» blocks — demands `com_content.article` **and** `view=article`. Narrowing the
first to match the second is precisely the bug that was fixed in PR #1: listings lost their
author links. Non-HTML formats are rejected, so RSS feeds get a plain name.

**The `author` meta tag must stay inside the `isEligible()` branch.** In a listing, every item
would overwrite the previous one's name and the last article on the page would win. It is
restored to a plain name in `onBeforeCompileHead` because `com_content` builds that tag from
`$item->author`, which by then holds an anchor.

**The plugin cannot clear `contact_link` itself.** `plg_content_contact` has `ordering = 2`
against `authorslist`'s `0`, so it sets that property *after* we run. Guarding against a double
anchor is the layout's job — on the reference site that is a template override,
`overrides/layouts/joomla/content/info_block/author.php`.

**Every layout that prints an author echoes `$item->author` unescaped.** That is what makes the
anchor technique sanctioned rather than a hack, and it is also why anything interpolating that
property into an attribute breaks. Helix 2.2.9 added `title="…$item->author…"` to
`<span class="createdby">` and needed the override above.

**Sorting in «Больше статей» is newest-first.** The legacy component's `rdate` parameter always
intended that but passed a nonexistent column name and silently fell back to `ordering DESC`.

## JED readiness

Audited 2026-08-22 against the sources in this repository.

**Passing:**

- 29 PHP files, every one with `defined('_JEXEC') or die;` and a GPL v2+ header;
- no `eval`, `base64_decode`, `shell_exec`, backticks;
- no external URLs, CDNs, fonts or tracking of any kind;
- table names only through `#__`;
- all user-facing strings through `COM_AUTHORSLIST_*` keys, en-GB primary, ru-RU supplied;
- install, uninstall and `sql/updates/mysql` schema paths all present;
- `method="upgrade"`, namespace declared, admin menu and submenu declared.

**Missing, and each one is a listing blocker or close to it:**

1. **`LICENSE.txt` is referenced but never shipped.** Both manifests say
   *"see LICENSE.txt"*, the repository file is named `LICENSE`, and it is not in any `<files>`
   list — so nothing installs it. The GPL text has to ship with the extension.
2. **No `<updateservers>`.** Without one, nobody who installs this ever learns that 1.0.1
   exists. Needs a hosted `update.xml` and a `<changelogurl>` alongside it.
3. **Component and plugin install separately.** The plugin is not optional — without it the
   byline is not a link and the author block never renders. Ship a `pkg_authorslist` package
   manifest so one download installs both, in the right order, and uninstalls cleanly.
4. **`<copyright>` says "All rights reserved" next to a GPL licence.** Contradictory wording;
   reviewers do notice.
5. **`<authorUrl>` is empty.**

## Not started — co-authorship

The map table supports several authors per article with roles and ordering, but nothing writes
more than one row per article yet, and `role` is not read by anything. What is missing is the
editing UI: a field on the article form to attach authors.

The plugin already renders one «Об авторе» block per mapped author and deliberately suppresses
the «Больше статей» block when an article has more than one author, because that heading is
singular. That gating is the first thing to revisit when the feature is built.

## House rules

- `defined('_JEXEC') or die;` in every PHP file, GPL v2+ docblock header, `#__` prefixes only,
  no external libraries or CDNs, Joomla Coding Standards (PSR-12, 4 spaces).
- Every user-facing string is a language key; en-GB is the primary language.
- Fix the extension **in this repository** and reinstall through the package. Never patch the
  copy installed in a site — the next build overwrites it and the bug comes back.
