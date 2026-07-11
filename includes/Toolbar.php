<?php
/**
 * Facade for the shared page-actions toolbar: extracts navigation groups from a
 * SkinMustache skin's template data and renders the toolbar to HTML.
 *
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\KZEditorToolbar;

use MediaWiki\Html\TemplateParser;

/**
 * Skin-facing entry point. A skin extracts its portlet data (which any
 * SkinMustache skin exposes), optionally augments the groups, and asks for
 * ready-to-inject HTML — so both the Cassandra (main) and KolzchutYoungSkin
 * (teen) skins share one implementation.
 *
 * Typical use from a skin's getTemplateData():
 *   $parent = parent::getTemplateData();
 *   $groups = Toolbar::extractGroups(
 *       $parent['data-portlets'] ?? [],
 *       $parent['data-portlets-sidebar'] ?? []
 *   );
 *   $data['html-editor-toolbar'] = Toolbar::renderHtml( $groups, [
 *       'label'      => $this->msg( 'kzeditortoolbar-label' )->text(),
 *       'more-label' => $this->msg( 'kzeditortoolbar-more' )->text(),
 *       'user-tools-label' => $this->msg( 'kzeditortoolbar-user-tools' )->text(),
 *       'blocklist'  => [ 'talk' ],
 *       'promote'    => [ 'markmajorchange' ],
 *   ] );
 */
class Toolbar {

	/** Toolbox (p-tb) ids that belong to the "page tools" overflow section. */
	private const PAGE_TOOL_KEYS = [ 'whatlinkshere', 'recentchangeslinked', 'info' ];

	/** Toolbox (p-tb) ids that belong to the "user tools" overflow section. */
	private const USER_TOOL_KEYS = [ 'contributions', 'log', 'blockip', 'emailuser', 'userrights' ];

	/**
	 * Extract the toolbar's content-navigation groups from parent template data.
	 *
	 * @param array $portlets The `data-portlets` array from SkinMustache.
	 * @param array $sidebarPortlets The `data-portlets-sidebar` array.
	 * @return array{tabs:array,actions:array,tools:array,user-tools:array}
	 */
	public static function extractGroups( array $portlets, array $sidebarPortlets ): array {
		$views = self::extractPortlet( $portlets['data-views'] ?? [] );
		$actions = self::extractPortlet( $portlets['data-actions'] ?? [] );
		$namespaces = self::extractPortlet( $portlets['data-namespaces'] ?? [] );
		$associated = self::extractPortlet( $portlets['data-associated-pages'] ?? [] );

		// Tabs = page/namespace tabs (talk, subject) + views (read/edit/history).
		// Union keeps the first occurrence of each key.
		$tabs = $associated + $namespaces + $views;

		$toolbox = self::extractToolbox( $sidebarPortlets );

		return [
			'tabs'       => $tabs,
			'actions'    => $actions,
			'tools'      => array_intersect_key( $toolbox, array_flip( self::PAGE_TOOL_KEYS ) ),
			'user-tools' => array_intersect_key( $toolbox, array_flip( self::USER_TOOL_KEYS ) ),
		];
	}

	/**
	 * Render the toolbar to HTML. Returns '' when there is nothing to show.
	 *
	 * @param array $groups Groups from {@see extractGroups()} (may be augmented).
	 * @param array $options See {@see EditorToolbar::__construct()}.
	 * @return string
	 */
	public static function renderHtml( array $groups, array $options = [] ): string {
		// The toolbar's own labels default to this extension's messages; a skin
		// only passes them to override the wording.
		$options['label'] ??= wfMessage( 'kzeditortoolbar-label' )->text();
		$options['more-label'] ??= wfMessage( 'kzeditortoolbar-more' )->text();
		$options['user-tools-label'] ??= wfMessage( 'kzeditortoolbar-user-tools' )->text();

		$data = ( new EditorToolbar( $groups, $options ) )->getTemplateData();
		if ( empty( $data['has-items'] ) ) {
			return '';
		}
		$parser = new TemplateParser( __DIR__ . '/../templates' );
		return $parser->processTemplate( 'EditorToolbar', $data );
	}

	/**
	 * Flatten a portlet's array-items into a key => item map.
	 *
	 * @param array $portlet A `data-*` portlet from SkinMustache.
	 * @return array<string,array>
	 */
	private static function extractPortlet( array $portlet ): array {
		$items = [];
		foreach ( $portlet['array-items'] ?? [] as $item ) {
			$key = $item['name'] ?? '';
			if ( $key === '' ) {
				continue;
			}
			$link = $item['array-links'][0] ?? [];
			$attrs = [];
			foreach ( $link['array-attributes'] ?? [] as $attr ) {
				$attrs[$attr['key']] = $attr['value'];
			}
			$items[$key] = [
				'id' => $item['id'] ?? '',
				'class' => $item['class'] ?? '',
				// Core marks the current view/edit tab with a 'selected' class.
				'selected' => (bool)preg_match( '/(^|\s)selected(\s|$)/', $item['class'] ?? '' ),
				'href' => $attrs['href'] ?? '',
				'text' => $link['text'] ?? '',
				'title' => $attrs['title'] ?? '',
				'accesskey' => $attrs['accesskey'] ?? '',
			];
		}
		return $items;
	}

	/**
	 * Extract the toolbox (p-tb) items keyed by their short id (t-* stripped).
	 *
	 * @param array $sidebarPortlets The `data-portlets-sidebar` array.
	 * @return array<string,array>
	 */
	private static function extractToolbox( array $sidebarPortlets ): array {
		$portlet = self::findSidebarPortlet( $sidebarPortlets, 'p-tb' );
		$toolbox = [];
		foreach ( $portlet['array-items'] ?? [] as $item ) {
			$id = preg_replace( '/^t-/', '', $item['id'] ?? '' );
			if ( $id === '' ) {
				continue;
			}
			$link = $item['array-links'][0] ?? [];
			$attrs = [];
			foreach ( $link['array-attributes'] ?? [] as $attr ) {
				$attrs[$attr['key']] = $attr['value'];
			}
			$toolbox[$id] = [
				'id' => $item['id'] ?? '',
				'class' => $item['class'] ?? '',
				'href' => $attrs['href'] ?? '',
				'text' => $link['text'] ?? '',
				'title' => $attrs['title'] ?? '',
				'accesskey' => $attrs['accesskey'] ?? '',
			];
		}
		return $toolbox;
	}

	/**
	 * Find a sidebar portlet by id (e.g. 'p-tb'). In modern MediaWiki the
	 * sidebar blocks are split into a "first" portlet and the rest.
	 *
	 * @param array $sidebarPortlets
	 * @param string $id
	 * @return array
	 */
	private static function findSidebarPortlet( array $sidebarPortlets, string $id ): array {
		$portlets = [];
		if ( isset( $sidebarPortlets['data-portlets-first'] ) ) {
			$portlets[] = $sidebarPortlets['data-portlets-first'];
		}
		foreach ( $sidebarPortlets['array-portlets-rest'] ?? [] as $portlet ) {
			$portlets[] = $portlet;
		}
		foreach ( $portlets as $portlet ) {
			if ( is_array( $portlet ) && ( $portlet['id'] ?? '' ) === $id ) {
				return $portlet;
			}
		}
		return [];
	}
}
