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
	const PREFS_KEY = 'foa-cleaner-reading-prefs';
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

	function readPrefs() {
		var defaults = { measure: 'standard', size: 'md', font: 'sans' };
		try {
			var raw = window.localStorage.getItem( PREFS_KEY );
			if ( ! raw ) {
				return defaults;
			}
			var parsed = JSON.parse( raw );
			return {
				measure: parsed && parsed.measure === 'narrow' ? 'narrow' : 'standard',
				size: parsed && ( parsed.size === 'sm' || parsed.size === 'lg' ) ? parsed.size : 'md',
				font: parsed && parsed.font === 'serif' ? 'serif' : 'sans',
			};
		} catch ( err ) {
			return defaults;
		}
	}

	function writePrefs( prefs ) {
		try {
			window.localStorage.setItem( PREFS_KEY, JSON.stringify( prefs ) );
		} catch ( err ) {
			// Ignore storage restrictions.
		}
	}

	function applyReadingPrefs( prefs ) {
		if ( prefs.measure === 'narrow' ) {
			root.setAttribute( 'data-foa-read-measure', 'narrow' );
		} else {
			root.removeAttribute( 'data-foa-read-measure' );
		}

		if ( prefs.size === 'sm' || prefs.size === 'lg' ) {
			root.setAttribute( 'data-foa-read-size', prefs.size );
		} else {
			root.removeAttribute( 'data-foa-read-size' );
		}

		if ( prefs.font === 'serif' ) {
			root.setAttribute( 'data-foa-read-font', 'serif' );
		} else {
			root.removeAttribute( 'data-foa-read-font' );
		}

		var map = [
			{ attr: 'data-foa-pref-measure', val: prefs.measure },
			{ attr: 'data-foa-pref-size', val: prefs.size },
			{ attr: 'data-foa-pref-font', val: prefs.font },
		];
		map.forEach( function ( item ) {
			document.querySelectorAll( '[' + item.attr + ']' ).forEach( function ( btn ) {
				var active = btn.getAttribute( item.attr ) === item.val;
				btn.classList.toggle( 'is-active', active );
				btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
		} );
	}

	function closePrefsPopover() {
		var popover = document.getElementById( 'foa-reading-prefs' );
		var toggle = document.querySelector( '[data-foa-reading-prefs-toggle]' );
		if ( popover ) {
			popover.setAttribute( 'hidden', '' );
		}
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', 'false' );
		}
	}

	function initReadingPrefs() {
		var popover = document.getElementById( 'foa-reading-prefs' );
		var toggle = document.querySelector( '[data-foa-reading-prefs-toggle]' );
		if ( ! popover || ! toggle ) {
			return;
		}

		var prefs = readPrefs();
		applyReadingPrefs( prefs );

		toggle.addEventListener( 'click', function ( event ) {
			event.stopPropagation();
			var isOpen = ! popover.hasAttribute( 'hidden' );
			if ( isOpen ) {
				closePrefsPopover();
			} else {
				popover.removeAttribute( 'hidden' );
				toggle.setAttribute( 'aria-expanded', 'true' );
			}
		} );

		popover.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}
			var btn = event.target.closest( '[data-foa-pref-measure], [data-foa-pref-size], [data-foa-pref-font]' );
			if ( ! btn ) {
				return;
			}
			if ( btn.hasAttribute( 'data-foa-pref-measure' ) ) {
				prefs.measure = btn.getAttribute( 'data-foa-pref-measure' ) || 'standard';
			} else if ( btn.hasAttribute( 'data-foa-pref-size' ) ) {
				prefs.size = btn.getAttribute( 'data-foa-pref-size' ) || 'md';
			} else if ( btn.hasAttribute( 'data-foa-pref-font' ) ) {
				prefs.font = btn.getAttribute( 'data-foa-pref-font' ) || 'sans';
			}
			writePrefs( prefs );
			applyReadingPrefs( prefs );
			window.requestAnimationFrame( refreshProgress );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( popover.hasAttribute( 'hidden' ) || ! ( event.target instanceof Node ) ) {
				return;
			}
			if ( ! popover.contains( event.target ) && ! toggle.contains( event.target ) ) {
				closePrefsPopover();
			}
		} );
	}

	function applyFocusMode( active ) {
		if ( active ) {
			root.setAttribute( 'data-foa-focus', 'on' );
		} else {
			root.removeAttribute( 'data-foa-focus' );
			closePrefsPopover();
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
			var popover = document.getElementById( 'foa-reading-prefs' );
			if ( popover && ! popover.hasAttribute( 'hidden' ) ) {
				closePrefsPopover();
				var prefsToggle = document.querySelector( '[data-foa-reading-prefs-toggle]' );
				if ( prefsToggle && typeof prefsToggle.focus === 'function' ) {
					prefsToggle.focus();
				}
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
		initReadingPrefs();
		initFocusMode();
		initProgressBar();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
