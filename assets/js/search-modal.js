/**
 * FoA Cleaner — Command-Style Quick Search Modal (/ or Cmd/Ctrl+K).
 *
 * @package FoA_Cleaner
 * @since   1.1.0
 */
( function () {
	'use strict';

	function isTypingTarget( target ) {
		if ( ! ( target instanceof Element ) ) {
			return false;
		}
		var tag = target.tagName;
		if ( tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' ) {
			return true;
		}
		return Boolean( target.closest( '[contenteditable="true"], [contenteditable=""]' ) );
	}

	function hasOpenOverlay() {
		return Boolean(
			document.querySelector(
				'.wp-lightbox-overlay.active, dialog[open], #ldp-window:not([hidden]), .reading-panel.is-open, .reading-panel[open], [data-reading-panel-open][aria-expanded="true"]'
			)
		);
	}

	function init() {
		var dialog = document.getElementById( 'foa-search-modal' );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return;
		}

		var input = document.getElementById( 'foa-search-modal-input' );
		var closeBtn = dialog.querySelector( '[data-foa-search-close]' );

		function openModal() {
			if ( dialog.open ) {
				return;
			}
			dialog.showModal();
			if ( input ) {
				input.focus();
				input.select();
			}
		}

		function closeModal() {
			if ( dialog.open ) {
				dialog.close();
			}
		}

		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', closeModal );
		}

		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				closeModal();
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}
			var trigger = event.target.closest( '[data-foa-search-open]' );
			if ( trigger ) {
				event.preventDefault();
				openModal();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.defaultPrevented ) {
				return;
			}

			var isCmdK = ( event.metaKey || event.ctrlKey ) && ! event.altKey && ! event.shiftKey && event.key.toLowerCase() === 'k';
			var isSlash = ! event.metaKey && ! event.ctrlKey && ! event.altKey && event.key === '/';

			if ( isCmdK ) {
				if ( dialog.open ) {
					event.preventDefault();
					closeModal();
					return;
				}
				if ( isTypingTarget( event.target ) || hasOpenOverlay() ) {
					return;
				}
				event.preventDefault();
				openModal();
				return;
			}

			if ( isSlash && ! dialog.open && ! isTypingTarget( event.target ) ) {
				if ( hasOpenOverlay() ) {
					return;
				}
				event.preventDefault();
				openModal();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
