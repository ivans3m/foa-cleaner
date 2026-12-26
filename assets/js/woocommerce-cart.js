/**
 * FoA Cleaner — Real-time WooCommerce Header Cart Badge Sync
 *
 * Keeps `.foa-wc-header-cart` count and accessible label synchronized with
 * WooCommerce Blocks Store API (`wc/store/cart`) and classic cart events.
 * Enqueued conditionally only when WooCommerce is active.
 */
( function () {
	'use strict';

	var config = window.foaCleanerWcCart || {};
	var labels = config.labels || {};

	function formatLabel( count ) {
		if ( count <= 0 ) {
			return labels.empty || 'Shopping cart';
		}
		var template = 1 === count
			? ( labels.singular || labels.withCount || 'Shopping cart, %d item' )
			: ( labels.plural || labels.withCount || 'Shopping cart, %d items' );
		return template.replace( '%d', String( count ) );
	}

	function updateCartLinks( count ) {
		var numeric = Number.isFinite( count ) ? Math.max( 0, Math.floor( count ) ) : 0;
		var links = document.querySelectorAll( 'a.foa-wc-header-cart' );
		if ( ! links.length ) {
			return;
		}

		var label = formatLabel( numeric );
		links.forEach( function ( link ) {
			var badge = link.querySelector( '.foa-wc-header-cart__count' );
			var currentDomCount = badge ? parseInt( badge.textContent || '0', 10 ) : null;
			if ( currentDomCount === numeric && link.getAttribute( 'aria-label' ) === label ) {
				return;
			}
			link.setAttribute( 'aria-label', label );
			if ( badge ) {
				badge.textContent = String( numeric );
				badge.classList.toggle( 'is-empty', numeric <= 0 );
			}
		} );
	}

	var inFlightFetch = false;
	var lastSyncAt = 0;

	function fetchStoreCartCount() {
		if ( ! config.cartEndpoint || 'function' !== typeof window.fetch || inFlightFetch ) {
			return;
		}
		inFlightFetch = true;
		window.fetch( config.cartEndpoint, { credentials: 'same-origin' } )
			.then( function ( res ) {
				return res.ok ? res.json() : null;
			} )
			.then( function ( data ) {
				if ( data && 'number' === typeof data.items_count ) {
					lastSyncAt = Date.now();
					updateCartLinks( data.items_count );
				}
			} )
			.catch( function () {} )
			.finally( function () {
				inFlightFetch = false;
			} );
	}

	function subscribeToStoreApi() {
		if ( ! window.wp || ! window.wp.data || 'function' !== typeof window.wp.data.subscribe ) {
			return false;
		}

		var selectCart = function () {
			try {
				var store = window.wp.data.select( 'wc/store/cart' );
				if ( ! store || 'function' !== typeof store.getCartData ) {
					return null;
				}
				if ( 'function' === typeof store.hasFinishedResolution && ! store.hasFinishedResolution( 'getCartData' ) ) {
					return null;
				}
				var data = store.getCartData();
				if ( data && 'number' === typeof data.itemsCount ) {
					return data.itemsCount;
				}
			} catch ( e ) {
				return null;
			}
			return null;
		};

		var lastCount = null;
		var initial = selectCart();
		if ( null !== initial ) {
			lastCount = initial;
			lastSyncAt = Date.now();
			updateCartLinks( initial );
		}

		window.wp.data.subscribe( function () {
			var next = selectCart();
			if ( null !== next && next !== lastCount ) {
				lastCount = next;
				lastSyncAt = Date.now();
				updateCartLinks( next );
			}
		} );

		return true;
	}

	function init() {
		if ( ! document.querySelector( 'a.foa-wc-header-cart' ) ) {
			return;
		}

		subscribeToStoreApi();

		[ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart' ].forEach( function ( evt ) {
			document.body.addEventListener( evt, fetchStoreCartCount );
		} );

		if ( window.jQuery && typeof window.jQuery === 'function' ) {
			window.jQuery( document.body ).on(
				'added_to_cart removed_from_cart',
				function () {
					lastSyncAt = Date.now();
				}
			);
		}

		// Fallback for WooCommerce Interactivity API catalog add-to-cart clicks when no Store API event fires.
		var fallbackTimer = null;
		document.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}
			var target = event.target.closest(
				'.wc-block-components-product-button .add_to_cart_button, .wp-block-woocommerce-product-button .add_to_cart_button, .products .add_to_cart_button.ajax_add_to_cart'
			);
			if ( target ) {
				var clickedAt = Date.now();
				if ( fallbackTimer ) {
					window.clearTimeout( fallbackTimer );
				}
				fallbackTimer = window.setTimeout( function () {
					if ( lastSyncAt < clickedAt ) {
						fetchStoreCartCount();
					}
				}, 800 );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
