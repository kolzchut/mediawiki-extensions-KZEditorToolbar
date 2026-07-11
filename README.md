# KZEditorToolbar

A fixed, icon-based **page-actions toolbar** for the Kol-Zchut MediaWiki skins,
shown to logged-in users. Packaged as an extension so the Cassandra (main site)
and KolzchutYoungSkin (teen site) skins share one implementation.

Two tiers:

- **Primary** — always-visible icon buttons: the core tabs (read/edit, talk,
  history) plus watch/unwatch.
- **Overflow** — a `⋯ more` dropdown holding every other action (move, delete,
  protect, purge, upload, extension actions like export-for-translation) and
  the toolbox tools (what-links-here, related changes, page info, and the user
  tools: contributions, logs, block, e-mail, user rights).

## What it provides

| Piece | Location |
|-------|----------|
| Builder (primary/overflow split, ordering, icons) | `includes/EditorToolbar.php` |
| Skin facade (portlet extraction + render-to-HTML)  | `includes/Toolbar.php` |
| Markup | `templates/EditorToolbar.mustache` |
| Styles | `modules/editor-toolbar.less` → module `ext.kzEditorToolbar.styles` |
| Icons  | `modules/icons/*.svg` (WikimediaUI masks) → `ext.kzEditorToolbar.icons` |
| i18n   | `kzeditortoolbar-*` |

## Using it from a skin

A SkinMustache skin, in its `getTemplateData()`:

```php
use MediaWiki\Extension\KZEditorToolbar\Toolbar;

$parent = parent::getTemplateData();

// Only for logged-in users.
if ( $this->getUser()->isRegistered() ) {
    $groups = Toolbar::extractGroups(
        $parent['data-portlets'] ?? [],
        $parent['data-portlets-sidebar'] ?? []
    );
    // Optional: augment groups (e.g. add an upload action) and pass overrides.
    // Labels default to this extension's own messages; pass them only to
    // override. A skin usually passes just its behavioural choices:
    $data['html-editor-toolbar'] = Toolbar::renderHtml( $groups, [
        'blocklist'        => [ 'talk' ],
        'promote'          => [ 'markmajorchange', 'exportfortranslation' ],
        'title-overrides'  => [ 'history' => $lastModifiedSummary ],
    ] );
}
```

Then in the skin's Mustache template: `{{{html-editor-toolbar}}}` (renders
nothing when empty).

Finally, load the modules in the skin's `getDefaultModules()` for logged-in
users:

- `ext.kzEditorToolbar.styles`, `ext.kzEditorToolbar.icons`
- `bootstrap.dropdown` (or any dropdown lib providing `.open`/`.dropup`)
- `mediawiki.page.watch.ajax` (so watch toggles without a reload)

## Options

`Toolbar::renderHtml( $groups, $options )` / `new EditorToolbar( $groups, $options )`:

- `label`, `more-label`, `user-tools-label` — optional label overrides; each
  defaults to this extension's own message (`kzeditortoolbar-label` etc.).
- `icon-overrides` — `[ navKey => iconName ]`. Unknown keys fall back to a
  generic icon, so extension-added actions still render.
- `title-overrides` — `[ navKey => tooltip ]` (e.g. a RealLastUpdate summary on
  `history`).
- `blocklist` — nav keys to drop entirely (e.g. `[ 'talk' ]`).
- `promote` — nav keys to force into the primary row instead of overflow
  (e.g. `[ 'exportfortranslation' ]`). Cannot show an item the skin never
  supplied (e.g. `exportfortranslation` only exists for users with the
  extension's `translator` right).

## Behaviour notes

- Each `<li>` keeps the standard content-action / toolbox id (`ca-edit`,
  `ca-watch`, `t-whatlinkshere`, …) and preserves the classes core assigned —
  notably `mw-watchlink`, which `mediawiki.page.watch.ajax` hooks onto.
- The current mode is never offered: core marks the active tab `selected`, and
  the builder drops selected **tab** items (watch/unwatch are exempt).
- Icons live in `modules/icons/`; add an SVG, register it in the ImageModule,
  and map the nav key in `EditorToolbar::ICON_MAP` (or pass `icon-overrides`).
