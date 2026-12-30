/* Runs store setup in small requests so shared hosting does not time out. */
( function () {
	'use strict';
	var out = document.getElementById( 'i6-setup-status' );
	if ( ! out ) {
		return;
	}
	var buttons = document.querySelectorAll( '[data-i6-setup]' );

	async function call( step, arg ) {
		var body = new FormData();
		body.append( 'action', 'i6_setup' );
		body.append( '_ajax_nonce', window.i6Admin.nonce );
		body.append( 'step', step );
		body.append( 'arg', arg || 0 );
		if ( step === 'taxes' ) {
			document.querySelectorAll( '#i6-taxes input:checked' ).forEach( function ( box ) {
				body.append( 'taxes[]', box.value );
			} );
		}
		var res = await fetch( window.i6Admin.ajax, { method: 'POST', body: body, credentials: 'same-origin' } );
		var json = await res.json();
		if ( ! json.success ) {
			throw new Error( step );
		}
		return json.data;
	}
	async function run( what ) {
		if ( what === 'store' ) {
			for ( var i = 0; i < window.i6Admin.steps.length; i++ ) {
				out.textContent = 'Setting up: step ' + ( i + 1 ) + ' of ' + window.i6Admin.steps.length;
				await call( window.i6Admin.steps[ i ] );
			}
			out.textContent = 'The store is set up.';
		} else if ( what === 'samples' ) {
			for ( var p = 0; p < window.i6Admin.products; p++ ) {
				out.textContent = 'Adding product ' + ( p + 1 ) + ' of ' + window.i6Admin.products;
				await call( 'product', p );
			}
			out.textContent = 'Sample products added.';
		} else {
			var left = 1;
			while ( left > 0 ) {
				left = ( await call( 'remove' ) ).left;
				out.textContent = 'Products left to remove: ' + left;
			}
			out.textContent = 'Sample products removed. Any that had been ordered are now drafts.';
		}
	}
	buttons.forEach( function ( button ) {
		button.addEventListener( 'click', async function () {
			var what = button.dataset.i6Setup;
			if ( what === 'remove' && ! window.confirm( 'Remove all sample products?' ) ) {
				return;
			}
			buttons.forEach( function ( b ) {
				b.disabled = true;
			} );
			try {
				await run( what );
			} catch ( e ) {
				out.textContent = 'Stopped at "' + e.message + '". It is safe to run this again.';
			}
			buttons.forEach( function ( b ) {
				b.disabled = false;
			} );
		} );
	} );
}() );
