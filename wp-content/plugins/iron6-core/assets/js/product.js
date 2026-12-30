/* Size and colour buttons that drive WooCommerce's own variation dropdowns. */
jQuery( function ( $ ) {
	$( '.variations_form' ).each( function () {
		var $form = $( this );
		var variations = $form.data( 'product_variations' ) || [];
		var $groups = $form.find( '.i6-swatches' );
		if ( ! $groups.length ) {
			return;
		}
		function select( name ) {
			return $form.find( 'select[name="' + name + '"]' );
		}
		// Can this value be bought, given the other choices already made?
		function state( name, value ) {
			var known = false;
			var stock = variations.some( function ( v ) {
				var match = Object.keys( v.attributes ).every( function ( key ) {
					var want = key === name ? value : select( key ).val();
					return ! want || ! v.attributes[ key ] || v.attributes[ key ] === want;
				} );
				known = known || match;
				return match && v.is_in_stock && v.is_purchasable;
			} );
			return { known: known, stock: stock };
		}
		function sync() {
			$groups.each( function () {
				var name = $( this ).data( 'attribute' );
				var current = select( name ).val();
				$( this ).find( '.i6-swatch' ).each( function () {
					var on = this.dataset.value === current;
					// Large products load variations over AJAX, so there is nothing to check here.
					var s = variations.length ? state( name, this.dataset.value ) : { known: true, stock: true };
					this.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
					this.classList.toggle( 'is-out', ! s.known || ! s.stock );
					var label = this.querySelector( '.i6-swatch__label' ).textContent;
					this.setAttribute( 'aria-label', label + ( s.stock ? '' : ', sold out' ) );
				} );
			} );
		}
		// Show the photo for the chosen colour, even before a size is picked. WooCommerce resets the gallery
		// a moment after an incomplete choice, so wait for that and for any slide in progress.
		var photoTimer;
		function photo() {
			var match = variations.find( function ( v ) {
				return Object.keys( v.attributes ).every( function ( key ) {
					var want = select( key ).val();
					return ! want || ! v.attributes[ key ] || v.attributes[ key ] === want;
				} );
			} );
			var chosen = $form.find( '.variations select' ).toArray().some( function ( el ) {
				return el.value;
			} );
			clearTimeout( photoTimer );
			if ( ! match || ! chosen || ! match.image ) {
				return;
			}
			photoTimer = setTimeout( function slide() {
				var gallery = $form.closest( '.product' ).find( '.woocommerce-product-gallery' );
				var slider = gallery.data( 'flexslider' );
				if ( slider && slider.animating ) {
					photoTimer = setTimeout( slide, 60 );
					return;
				}
				var thumb = gallery.find( '.flex-control-nav img' ).filter( function () {
					return this.getAttribute( 'src' ) === match.image.gallery_thumbnail_src;
				} );
				if ( thumb.length && ! thumb.hasClass( 'flex-active' ) ) {
					thumb.trigger( 'flexslider-click' );
				}
			}, 60 );
		}
		$form.on( 'change', '.variations select', photo );
		$groups.prop( 'hidden', false ).each( function () {
			select( $( this ).data( 'attribute' ) ).addClass( 'i6-visually-hidden' ).attr( { tabindex: -1, 'aria-hidden': 'true' } );
		} );
		$form.on( 'click', '.i6-swatch', function () {
			var $select = select( $( this ).parent().data( 'attribute' ) );
			var value = this.dataset.value;
			// WooCommerce removes options that do not fit the other choices. Clear those first so any value can be picked.
			if ( ! $select.find( 'option[value="' + value + '"]' ).length ) {
				$form.find( '.variations select' ).not( $select ).val( '' ).trigger( 'change' );
			}
			$select.val( $select.val() === value ? '' : value ).trigger( 'change' );
		} );
		$form.on( 'woocommerce_update_variation_values reset_data found_variation', sync );
		sync();
	} );

	$( document ).on( 'click', '[data-i6-dialog]', function ( e ) {
		var dialog = document.getElementById( this.dataset.i6Dialog );
		if ( dialog && dialog.showModal ) {
			e.preventDefault();
			dialog.showModal();
		}
	} );
	$( document ).on( 'click', 'dialog.i6-dialog', function ( e ) {
		if ( e.target === this ) {
			this.close();
		}
	} );
} );
