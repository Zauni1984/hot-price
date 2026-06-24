/* global HotPriceAdmin, wp */
( function () {
	if ( typeof HotPriceAdmin === 'undefined' ) {
		return;
	}

	const { restBase, nonce, i18n } = HotPriceAdmin;

	function call( path, opts = {} ) {
		opts.headers = Object.assign( { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' }, opts.headers || {} );
		return fetch( restBase + path, opts ).then( async ( resp ) => {
			const json = await resp.json().catch( () => ( {} ) );
			if ( ! resp.ok ) {
				throw new Error( ( json && json.message ) || i18n.genericError );
			}
			return json;
		} );
	}

	document.addEventListener( 'click', ( event ) => {
		const approve = event.target.closest( '.hp-act-approve' );
		const reject  = event.target.closest( '.hp-act-reject' );
		const test    = event.target.closest( '#hp-test-ebay' );
		const scan    = event.target.closest( '#hp-scan-now' );

		if ( approve ) {
			event.preventDefault();
			if ( ! window.confirm( i18n.confirmApprove ) ) return;
			const id = approve.dataset.id;
			call( '/suggestion/' + encodeURIComponent( id ) + '/approve', { method: 'POST' } )
				.then( () => window.location.reload() )
				.catch( ( err ) => window.alert( err.message ) );
		}

		if ( reject ) {
			event.preventDefault();
			if ( ! window.confirm( i18n.confirmReject ) ) return;
			const id = reject.dataset.id;
			call( '/suggestion/' + encodeURIComponent( id ) + '/reject', { method: 'POST' } )
				.then( () => window.location.reload() )
				.catch( ( err ) => window.alert( err.message ) );
		}

		if ( test ) {
			event.preventDefault();
			const out = document.getElementById( 'hp-test-ebay-result' );
			out.textContent = '…';
			call( '/ebay/test', { method: 'POST' } )
				.then( ( res ) => {
					out.textContent = res.message || 'OK';
					out.style.color = res.ok ? '#1f7a35' : '#9b2018';
				} )
				.catch( ( err ) => { out.textContent = err.message; out.style.color = '#9b2018'; } );
		}

		if ( scan ) {
			event.preventDefault();
			const product = scan.dataset.product;
			const out = document.getElementById( 'hp-scan-now-result' );
			out.textContent = '…';
			call( '/scan', { method: 'POST', body: JSON.stringify( { product_id: Number( product ) } ) } )
				.then( ( res ) => { out.textContent = res.suggestion_id ? '#' + res.suggestion_id : 'no match'; } )
				.catch( ( err ) => { out.textContent = err.message; out.style.color = '#9b2018'; } );
		}
	} );

	const selectAll = document.getElementById( 'hp-select-all' );
	if ( selectAll ) {
		selectAll.addEventListener( 'change', ( e ) => {
			document.querySelectorAll( 'input[name="suggestion_ids[]"]' ).forEach( ( cb ) => { cb.checked = e.target.checked; } );
		} );
	}
} )();
