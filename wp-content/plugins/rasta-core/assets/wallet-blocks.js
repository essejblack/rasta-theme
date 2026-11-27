( function () {
	var data = wc.wcSettings.getSetting( 'rasta_wallet_data', {} );
	var el = wp.element.createElement;
	var Content = function () {
		return el( 'p', null, data.label || '' );
	};
	wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'rasta_wallet',
		label: el( 'span', null, data.title ),
		ariaLabel: data.title,
		content: el( Content ),
		edit: el( Content ),
		// The server-side gateway re-checks the balance; this only hides it when clearly insufficient.
		canMakePayment: function ( args ) {
			var t = args.cartTotals;
			var total = t ? parseInt( t.total_price, 10 ) / Math.pow( 10, t.currency_minor_unit ) : 0;
			return ( data.balance || 0 ) >= total;
		},
		supports: { features: [ 'products' ] },
	} );
} )();
