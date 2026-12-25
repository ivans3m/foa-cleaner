/**
 * FoA Cleaner — Single-Post Focus Mode & 1px Reading Progress Bar.
 *
 * Conditionally loaded only on single posts (is_singular( 'post' )).
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */
( function () {
	'use strict';

	const SESSION_KEY = 'foa-cleaner-focus-mode';
	const root = document.documentElement;
	const labels = Object.assign(
		{
			enterFocus: 'Enter focus mode',
			exitFocus: 'Exit focus mode',
			focusLabel: 'Focus',
			exitLabel: 'Exit focus',
		},
		window.foaCleanerFocusMode || {}
	);

	function readFocusState() {
		try {
			return window.sessionStorage.getItem( SESSION_KEY ) === 'on';
		} catch ( err ) {
			return false;
		}
	}

	function writeFocusState( active ) {
		try {
			if ( active ) {
				window.sessionStorage.setItem( SESSION_KEY, 'on' );
			} else {
				window.sessionStorage.removeItem( SESSION_KEY );
			}
		} catch ( err ) {
			// Ignore sessionStorage restrictions.
		}
	}

	let refreshProgress = function () {};

	function applyFocusMode( active ) {
		if ( active ) {
			root.setAttribute( 'data-foa-focus', 'on' );
		} else {
			root.removeAttribute( 'data-foa-focus' );
		}

		const toggles = document.querySelectorAll( '[data-foa-focus-toggle]' );
		toggles.forEach( function ( button ) {
			const nextLabel = active ? labels.exitFocus : labels.enterFocus;
			button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			button.setAttribute( 'aria-label', nextLabel );
			const textEl = button.querySelector( '.foa-focus-toggle-text' );
			if ( textEl ) {
				textEl.textContent = active ? labels.exitLabel : labels.focusLabel;
			}
		} );

		window.requestAnimationFrame( refreshProgress );
	}

	function restoreFocusToToggle() {
		const toggle = document.querySelector( '[data-foa-focus-toggle]' );
		if ( toggle && typeof toggle.focus === 'function' ) {
			toggle.focus();
		}
	}

	function initFocusMode() {
		const hasToggle = document.querySelector( '[data-foa-focus-toggle]' );
		if ( ! hasToggle ) {
			return;
		}

		if ( readFocusState() ) {
			applyFocusMode( true );
		}

		document.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}
			const trigger = event.target.closest( '[data-foa-focus-toggle], [data-foa-focus-exit]' );
			if ( ! trigger ) {
				return;
			}
			event.preventDefault();
			const isExit = trigger.hasAttribute( 'data-foa-focus-exit' );
			const next = isExit ? false : root.getAttribute( 'data-foa-focus' ) !== 'on';
			writeFocusState( next );
			applyFocusMode( next );
			if ( isExit ) {
				restoreFocusToToggle();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key !== 'Escape' || root.getAttribute( 'data-foa-focus' ) !== 'on' ) {
				return;
			}
			if ( document.querySelector( '.wp-lightbox-overlay.active, dialog[open]' ) ) {
				return;
			}
			writeFocusState( false );
			applyFocusMode( false );
			restoreFocusToToggle();
		} );
	}

	function initProgressBar() {
		const bar = document.querySelector( '.foa-reading-progress__bar' );
		const article = document.querySelector( '.foa-single-article' ) || document.querySelector( 'main' );
		if ( ! bar || ! article ) {
			return;
		}

		// Yield to off-main-thread CSS Scroll-Driven Animations when natively supported.
		if ( window.CSS && typeof window.CSS.supports === 'function' && window.CSS.supports( 'animation-timeline', 'scroll()' ) ) {
			return;
		}

		let ticking = false;

		function update() {
			ticking = false;
			const rect = article.getBoundingClientRect();
			const articleTop = rect.top + window.scrollY;
			const rawScrollable = article.offsetHeight - window.innerHeight * 0.7;
			const progress = rawScrollable <= 0
				? 1
				: Math.min( 1, Math.max( 0, ( window.scrollY - articleTop ) / rawScrollable ) );
			bar.style.transform = 'scaleX(' + progress.toFixed( 4 ) + ')';
		}

		refreshProgress = update;

		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}

		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll, { passive: true } );
		update();
	}

	function init() {
		initFocusMode();
		initProgressBar();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
