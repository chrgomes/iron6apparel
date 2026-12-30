/* GA4 with opt-in consent. Nothing is loaded from Google, and no cookie is set by Google, until the visitor accepts. */
( function () {
	'use strict';
	var cfg = window.i6Analytics;
	if ( ! cfg ) {
		return;
	}
	var queue = [];
	var live = false;

	function consent() {
		var m = document.cookie.match( /(?:^|; )i6_consent=(granted|denied)/ );
		return m ? m[ 1 ] : '';
	}
	function save( value ) {
		document.cookie = 'i6_consent=' + value + ';path=/;max-age=15552000;SameSite=Lax' + ( location.protocol === 'https:' ? ';Secure' : '' );
	}
	function send( name, params ) {
		params = Object.assign( { currency: cfg.currency }, params );
		if ( ! live ) {
			queue.push( [ name, params ] );
			return;
		}
		if ( name === 'purchase' ) {
			// A reload of the confirmation page must not count the order twice.
			var key = 'i6_p_' + params.transaction_id;
			try {
				if ( localStorage.getItem( key ) ) {
					return;
				}
				localStorage.setItem( key, '1' );
			} catch ( e ) {}
		}
		window.gtag( 'event', name, params );
		document.dispatchEvent( new CustomEvent( 'i6:event', { detail: { name: name, params: params } } ) );
	}
	function start() {
		window.dataLayer = window.dataLayer || [];
		window.gtag = function () {
			window.dataLayer.push( arguments );
		};
		window.gtag( 'js', new Date() );
		window.gtag( 'config', cfg.id );
		var s = document.createElement( 'script' );
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( cfg.id );
		document.head.appendChild( s );
		live = true;
		queue.splice( 0 ).forEach( function ( e ) {
			send( e[ 0 ], e[ 1 ] );
		} );
	}
	function banner() {
		var box = document.createElement( 'section' );
		box.className = 'i6-consent';
		box.setAttribute( 'aria-label', 'Cookie choices' );
		var p = document.createElement( 'p' );
		p.textContent = 'We would like to use analytics cookies to see how the store is used. They stay off unless you accept. ';
		if ( cfg.privacy ) {
			var a = document.createElement( 'a' );
			a.href = cfg.privacy;
			a.textContent = 'Privacy policy';
			p.appendChild( a );
		}
		box.appendChild( p );
		[ [ 'Decline', 'denied' ], [ 'Accept', 'granted' ] ].forEach( function ( b ) {
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.textContent = b[ 0 ];
			btn.addEventListener( 'click', function () {
				save( b[ 1 ] );
				box.remove();
				if ( b[ 1 ] === 'granted' && ! live ) {
					start();
				} else if ( b[ 1 ] === 'denied' && live ) {
					location.reload();
				}
			} );
			box.appendChild( btn );
		} );
		document.body.appendChild( box );
	}

	( cfg.events || [] ).forEach( function ( e ) {
		send( e.name, e.params );
	} );

	// Product page form.
	document.addEventListener( 'submit', function ( ev ) {
		var form = ev.target;
		if ( ! form.matches || ! form.matches( 'form.cart' ) ) {
			return;
		}
		var view = ( cfg.events || [] ).find( function ( e ) {
			return e.name === 'view_item';
		} );
		if ( view ) {
			var item = Object.assign( {}, view.params.items[ 0 ] );
			var qty = form.querySelector( '[name=quantity]' );
			var sku = document.querySelector( '.product_meta .sku' );
			item.quantity = qty ? Number( qty.value ) || 1 : 1;
			item.item_id = sku ? sku.textContent.trim() : item.item_id;
			// Use the price and options of the chosen variation, not the parent product.
			var id = form.querySelector( '[name=variation_id]' );
			var match = id && JSON.parse( form.dataset.product_variations || '[]' ).find( function ( v ) {
				return String( v.variation_id ) === id.value;
			} );
			if ( match ) {
				item.item_id = match.sku || item.item_id;
				item.price = match.display_price;
				item.item_variant = Array.from( form.querySelectorAll( '.variations select' ) ).map( function ( s ) {
					return s.options[ s.selectedIndex ].text;
				} ).join( ', ' );
			}
			send( 'add_to_cart', { value: item.price * item.quantity, items: [ item ] } );
		}
	} );
	// Product grid buttons.
	document.addEventListener( 'click', function ( ev ) {
		var b = ev.target.closest && ev.target.closest( '.ajax_add_to_cart' );
		if ( b ) {
			var price = Number( b.dataset.i6_price ) || 0;
			send( 'add_to_cart', { value: price, items: [ { item_id: b.dataset.product_sku || b.dataset.product_id, item_name: b.dataset.i6_name, price: price, quantity: 1 } ] } );
		}
		if ( ev.target.closest && ev.target.closest( '[data-i6-consent]' ) ) {
			ev.preventDefault();
			if ( ! document.querySelector( '.i6-consent' ) ) {
				banner();
			}
		}
	} );

	if ( consent() === 'granted' ) {
		start();
	} else if ( ! consent() ) {
		banner();
	}
}() );
