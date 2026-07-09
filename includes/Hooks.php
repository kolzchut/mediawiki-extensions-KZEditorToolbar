<?php
/**
 * Hook handlers for the KZEditorToolbar extension.
 *
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\KZEditorToolbar;

use MediaWiki\Output\Hook\BeforePageDisplayHook;

/**
 * Loads the toolbar's own ResourceLoader modules, so consuming skins don't have
 * to. Runs in BeforePageDisplay (before <head> is serialized) — the render call
 * in the skin's getTemplateData() happens too late to register style modules.
 */
class Hooks implements BeforePageDisplayHook {

	/**
	 * @inheritDoc
	 */
	public function onBeforePageDisplay( $out, $skin ): void {
		// The toolbar is only rendered for logged-in users.
		if ( !$out->getUser()->isRegistered() ) {
			return;
		}
		// Only on skins that actually render the toolbar.
		$supportedSkins = $out->getConfig()->get( 'KZEditorToolbarSkins' );
		if ( !in_array( $skin->getSkinName(), $supportedSkins, true ) ) {
			return;
		}
		$out->addModuleStyles( [
			'ext.kzEditorToolbar.styles',
			'ext.kzEditorToolbar.icons',
		] );
		$out->addModules( 'ext.kzEditorToolbar.scripts' );
	}
}
