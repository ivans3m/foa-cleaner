/**
 * FoA Cleaner — Copy-to-Clipboard Button for core/code Blocks.
 *
 * Conditionally loaded only on singular views containing a core/code block.
 *
 * @package FoA_Cleaner
 * @since   0.1.0
 */
( function () {
	'use strict';

	const labels = Object.assign(
		{
			copy: 'Copy',
			copied: 'Copied',
			failed: 'Failed',
		},
		window.foaCleanerCopyCode || {}
	);

	const SVG_NS = 'http://www.w3.org/2000/svg';

	function createSvgIcon( extraClass, strokeWidth, shapes ) {
		const svg = document.createElementNS( SVG_NS, 'svg' );
		svg.setAttribute( 'class', 'foa-icon ' + extraClass );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'width', '14' );
		svg.setAttribute( 'height', '14' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', strokeWidth );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );

		shapes.forEach( function ( shape ) {
			const el = document.createElementNS( SVG_NS, shape.tag );
			Object.keys( shape.attrs ).forEach( function ( key ) {
				el.setAttribute( key, shape.attrs[ key ] );
			} );
			svg.appendChild( el );
		} );

		return svg;
	}

	function createCopyIcon() {
		return createSvgIcon( 'foa-icon-copy', '1.5', [
			{
				tag: 'rect',
				attrs: { width: '14', height: '14', x: '8', y: '8', rx: '2', ry: '2' },
			},
			{
				tag: 'path',
				attrs: { d: 'M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2' },
			},
		] );
	}

	function createCheckIcon() {
		return createSvgIcon( 'foa-icon-check', '1.75', [
			{
				tag: 'path',
				attrs: { d: 'M20 6 9 17l-5-5' },
			},
		] );
	}

	function copyText( text ) {
		if ( navigator.clipboard && typeof navigator.clipboard.writeText === 'function' ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			const previousFocus = document.activeElement;
			const textarea = document.createElement( 'textarea' );
			textarea.value = text;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.top = '0';
			textarea.style.left = '0';
			textarea.style.opacity = '0';
			document.body.appendChild( textarea );
			textarea.select();

			try {
				const ok = document.execCommand( 'copy' );
				document.body.removeChild( textarea );
				if ( previousFocus && typeof previousFocus.focus === 'function' ) {
					previousFocus.focus( { preventScroll: true } );
				}
				if ( ok ) {
					resolve();
				} else {
					reject( new Error( 'Copy failed' ) );
				}
			} catch ( err ) {
				document.body.removeChild( textarea );
				if ( previousFocus && typeof previousFocus.focus === 'function' ) {
					previousFocus.focus( { preventScroll: true } );
				}
				reject( err );
			}
		} );
	}

	function attachCopyButtons() {
		const blocks = document.querySelectorAll( 'pre.wp-block-code' );
		if ( ! blocks.length ) {
			return;
		}

		blocks.forEach( function ( pre ) {
			if ( pre.querySelector( '.foa-copy-code-btn' ) ) {
				return;
			}

			const code = pre.querySelector( 'code' );
			if ( ! code ) {
				return;
			}

			pre.classList.add( 'foa-has-copy-btn' );

			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'foa-copy-code-btn';
			button.setAttribute( 'aria-label', labels.copy );

			const labelSpan = document.createElement( 'span' );
			labelSpan.className = 'foa-copy-code-label';
			labelSpan.setAttribute( 'aria-live', 'polite' );
			labelSpan.textContent = labels.copy;

			button.appendChild( createCopyIcon() );
			button.appendChild( createCheckIcon() );
			button.appendChild( labelSpan );

			let resetTimer = null;

			button.addEventListener( 'click', function () {
				const text = code.innerText || code.textContent || '';

				copyText( text )
					.then( function () {
						button.classList.add( 'is-copied' );
						labelSpan.textContent = labels.copied;
						button.setAttribute( 'aria-label', labels.copied );
					} )
					.catch( function () {
						button.classList.remove( 'is-copied' );
						labelSpan.textContent = labels.failed;
						button.setAttribute( 'aria-label', labels.failed );
					} )
					.finally( function () {
						if ( resetTimer ) {
							window.clearTimeout( resetTimer );
						}
						resetTimer = window.setTimeout( function () {
							button.classList.remove( 'is-copied' );
							labelSpan.textContent = labels.copy;
							button.setAttribute( 'aria-label', labels.copy );
						}, 1800 );
					} );
			} );

			pre.appendChild( button );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', attachCopyButtons );
	} else {
		attachCopyButtons();
	}
} )();
