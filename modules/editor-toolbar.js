/**
 * Behaviour for the page-actions toolbar.
 *
 * - Overflow ("more") menu: enhanced with core's checkbox-hack utility
 *   (the same mechanism Vector uses), so no bespoke dropdown code is needed.
 * - Watch button: core's AJAX watch updates the label text, tooltip and the
 *   <li> id, but not our icon. We keep the icon in sync via the public
 *   `wikipage.watchlistChange` hook.
 */
( function () {
	'use strict';

	const checkboxHack = require( 'mediawiki.page.ready' ).checkboxHack;

	function initOverflow( toolbar ) {
		const more = toolbar.querySelector( '.editor-toolbar__more' );
		if ( !more ) {
			return;
		}
		const checkbox = more.querySelector( '.editor-toolbar__more-checkbox' );
		const button = more.querySelector( '.editor-toolbar__toggle' );
		const target = more.querySelector( '.editor-toolbar__overflow' );
		if ( checkbox && button && target ) {
			checkboxHack.bind( window, checkbox, button, target );
		}
	}

	function initWatchIcon( toolbar ) {
		mw.hook( 'wikipage.watchlistChange' ).add( ( isWatched ) => {
			// The <li> keeps its mw-watchlink class across AJAX toggles.
			const icon = toolbar.querySelector( '.mw-watchlink .editor-toolbar__icon' );
			if ( !icon ) {
				return;
			}
			icon.classList.toggle( 'eti-unstar', isWatched );
			icon.classList.toggle( 'eti-star', !isWatched );
		} );
	}

	function init() {
		const toolbar = document.getElementById( 'editorToolbar' );
		if ( !toolbar ) {
			return;
		}
		initOverflow( toolbar );
		initWatchIcon( toolbar );
	}

	if ( document.readyState !== 'loading' ) {
		init();
	} else {
		document.addEventListener( 'DOMContentLoaded', init );
	}
}() );
