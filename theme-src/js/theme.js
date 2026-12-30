/* Only the Bootstrap components the theme uses. */
import 'bootstrap/js/dist/offcanvas';
import 'bootstrap/js/dist/collapse';
import Offcanvas from 'bootstrap/js/dist/offcanvas';

// Submenus in the mobile menu.
document.querySelectorAll( '#mobile-menu .menu-item-has-children' ).forEach( ( item ) => {
	const link = item.querySelector( ':scope > a' );
	const sub = item.querySelector( ':scope > .sub-menu' );
	const button = document.createElement( 'button' );
	button.type = 'button';
	button.className = 'submenu-toggle';
	button.setAttribute( 'aria-expanded', 'false' );
	button.setAttribute( 'aria-label', link.textContent.trim() + ' categories' );
	sub.hidden = true;
	button.addEventListener( 'click', () => {
		sub.hidden = ! sub.hidden;
		button.setAttribute( 'aria-expanded', String( ! sub.hidden ) );
	} );
	link.after( button );
} );

// Escape closes an open desktop submenu.
document.querySelectorAll( '.main-nav .menu-item-has-children' ).forEach( ( item ) => {
	item.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Escape' ) {
			item.classList.add( 'is-closed' );
			item.querySelector( 'a' ).focus();
		}
	} );
	[ 'mouseleave', 'focusout' ].forEach( ( type ) =>
		item.addEventListener( type, ( e ) => {
			if ( ! item.contains( e.relatedTarget ) ) {
				item.classList.remove( 'is-closed' );
			}
		} )
	);
} );

const search = document.getElementById( 'site-search' );
if ( search ) {
	search.addEventListener( 'shown.bs.collapse', () => search.querySelector( 'input[type=search]' ).focus() );
}

// Show the cart drawer after adding from a product grid. WooCommerce announces this through jQuery.
if ( window.jQuery ) {
	window.jQuery( document.body ).on( 'added_to_cart', () => {
		const cart = document.getElementById( 'mini-cart' );
		if ( cart ) {
			Offcanvas.getOrCreateInstance( cart ).show();
		}
	} );
}
