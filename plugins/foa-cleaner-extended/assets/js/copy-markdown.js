/**
 * FoA Cleaner Extended — Frontend "Copy MD" button handler.
 */
( function () {
	'use strict';

	var cachedMarkdown = null;

	function getConfig() {
		return window.foaCleanerExtCopyMd || {};
	}

	function copyText( text ) {
		if ( navigator.clipboard && typeof navigator.clipboard.writeText === 'function' ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var textarea = document.createElement( 'textarea' );
			textarea.value = text;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.opacity = '0';
			document.body.appendChild( textarea );
			textarea.select();
			try {
				var ok = document.execCommand( 'copy' );
				document.body.removeChild( textarea );
				if ( ok ) {
					resolve();
				} else {
					reject( new Error( 'Copy failed' ) );
				}
			} catch ( err ) {
				document.body.removeChild( textarea );
				reject( err );
			}
		} );
	}

	function resolveMarkdown() {
		var config = getConfig();
		if ( null !== cachedMarkdown ) {
			return Promise.resolve( cachedMarkdown );
		}
		if ( typeof config.markdown === 'string' ) {
			cachedMarkdown = config.markdown;
			return Promise.resolve( cachedMarkdown );
		}
		if ( ! config.endpoint || 'function' !== typeof window.fetch ) {
			return Promise.reject( new Error( 'No Markdown source available.' ) );
		}
		return window.fetch( config.endpoint, { credentials: 'same-origin' } )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'HTTP ' + res.status );
				}
				return res.text();
			} )
			.then( function ( text ) {
				cachedMarkdown = text;
				return text;
			} );
	}

	document.addEventListener( 'click', function ( event ) {
		if ( ! ( event.target instanceof Element ) ) {
			return;
		}
		var button = event.target.closest( '[data-foa-copy-md]' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		var labels = getConfig().labels || {};
		var labelEl = button.querySelector( '.foa-copy-md-btn__label' );

		resolveMarkdown()
			.then( copyText )
			.then( function () {
				button.classList.add( 'is-copied' );
				if ( labelEl ) {
					labelEl.textContent = labels.copied || 'Copied MD';
				}
			} )
			.catch( function () {
				button.classList.remove( 'is-copied' );
				if ( labelEl ) {
					labelEl.textContent = labels.failed || 'Copy failed';
				}
			} )
			.finally( function () {
				window.setTimeout( function () {
					button.classList.remove( 'is-copied' );
					if ( labelEl ) {
						labelEl.textContent = labels.copy || 'Copy MD';
					}
				}, 1800 );
			} );
	} );
} )();
