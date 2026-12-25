jQuery( document ).ready( function ( $ ) {

	$( 'img.pods-qtip[data-pods-help]' ).each( function ( index, element ) {
		var $el = $( element );
		var alt = $el.attr( 'alt' ) || '';

		// Strip element overrides; name:false falls back to qtipopts which is removed.
		$el.removeAttr( 'data-qtipopts' ).removeData( 'qtipopts' );

		$el.qtip( {
			metadata: {
				name: false
			},

			content: {
				text: $( '<div/>' ).text( alt )
			},

			style: {
				classes: 'ui-tooltip-light ui-tooltip-shadow ui-tooltip-rounded'
			},

			show: {
				effect: function ( offset ) {
					$( this ).fadeIn( 'fast' );
				}
			},

			hide: {
				fixed: true,
				delay: 300
			},

			position: {
				container: $el.parent(),
				my: 'bottom left',
				adjust: {
					y: -14
				}
			}
		} );
	} );

} );
