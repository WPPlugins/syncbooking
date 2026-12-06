/* SyncBooking - Website settings screen */
( function () {
	var opt = ( window.sbtWebsite && window.sbtWebsite.option ) || 'syncbooking_theme_options';

	function field( name ) {
		return document.querySelector( '[name="' + opt + '[overrides][' + name + ']"]' );
	}

	// Buttons that ask before doing something that cannot be undone.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-sbt-confirm]' ) : null;
		if ( button && ! window.confirm( button.getAttribute( 'data-sbt-confirm' ) ) ) {
			event.preventDefault();
		}
	} );

	// Reset window.
	( function () {
		var openBtn = document.getElementById( 'sbt-reset-open' );
		var modal = document.getElementById( 'sbt-reset-modal' );
		var closeBtn = document.getElementById( 'sbt-reset-close' );
		var cancelBtn = document.getElementById( 'sbt-reset-cancel' );
		var panel = document.getElementById( 'sbt-reset-selected-panel' );
		var submitAll = document.getElementById( 'sbt-reset-submit-all' );
		var submitSelected = document.getElementById( 'sbt-reset-submit-selected' );
		if ( ! openBtn || ! modal ) {
			return;
		}

		function close() {
			modal.classList.remove( 'is-open' );
		}
		openBtn.addEventListener( 'click', function () {
			modal.classList.add( 'is-open' );
		} );
		closeBtn.addEventListener( 'click', close );
		cancelBtn.addEventListener( 'click', close );
		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				close();
			}
		} );

		modal.querySelectorAll( 'input[name="sbt_reset_scope_ui"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				var selected = 'selected' === radio.value && radio.checked;
				panel.style.display = selected ? '' : 'none';
				submitAll.style.display = selected ? 'none' : '';
				submitSelected.style.display = selected ? '' : 'none';
			} );
		} );
	} )();

	// Sellable structure: each mode shows only the fields that apply to it.
	( function () {
		var mode = field( 'SITE.rental_mode' );
		var entire = field( 'SITE.entire_label' );
		var unitLabel = field( 'SITE.unit_label' );
		var unitCount = field( 'SITE.unit_count' );
		function row( el ) {
			return el ? el.closest( '.sbt-editor-field' ) : null;
		}
		function syncSaleMode() {
			var isEntire = mode && 'entire' === mode.value;
			[ row( entire ) ].forEach( function ( r ) {
				if ( r ) {
					r.style.display = isEntire ? '' : 'none';
				}
			} );
			[ row( unitLabel ), row( unitCount ) ].forEach( function ( r ) {
				if ( r ) {
					r.style.display = isEntire ? 'none' : '';
				}
			} );
		}
		if ( mode ) {
			mode.addEventListener( 'change', syncSaleMode );
		}
		syncSaleMode();
	} )();

	// Unit titles: as many rows as units, none for the entire property.
	( function () {
		var count = field( 'SITE.unit_count' );
		var mode = field( 'SITE.rental_mode' );
		var box = document.querySelector( '[data-sbt-unit-names]' );
		var rows = document.querySelectorAll( '[data-sbt-unit-name-row]' );
		function syncRows() {
			var entire = mode && 'entire' === mode.value;
			var fallback = ( box && box.getAttribute( 'data-sbt-unit-count' ) ) || '1';
			var active = parseInt( count && count.value ? count.value : fallback, 10 ) || 1;
			rows.forEach( function ( r ) {
				var number = parseInt( r.getAttribute( 'data-sbt-unit-name-row' ), 10 );
				r.style.display = ! entire && number <= active ? '' : 'none';
			} );
		}
		if ( count ) {
			count.addEventListener( 'change', syncRows );
		}
		if ( mode ) {
			mode.addEventListener( 'change', syncRows );
		}
		syncRows();
	} )();

	// Menu editor.
	( function () {
		var wrap = document.getElementById( 'sbt-mrows' );
		if ( ! wrap ) {
			return;
		}
		wrap.addEventListener( 'click', function ( e ) {
			var up = e.target.closest( '.sbt-mrow-up' );
			var down = e.target.closest( '.sbt-mrow-down' );
			if ( ! up && ! down ) {
				return;
			}
			e.preventDefault();
			var r = e.target.closest( '.sbt-mrow' );
			if ( up && r.previousElementSibling ) {
				wrap.insertBefore( r, r.previousElementSibling );
			} else if ( down && r.nextElementSibling ) {
				wrap.insertBefore( r.nextElementSibling, r );
			}
		} );
		wrap.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'sbt-mrow-level' ) ) {
				var r = e.target.closest( '.sbt-mrow' );
				r.setAttribute( 'data-level', e.target.value );
				r.classList.toggle( 'sbt-mrow-sub', 'sub' === e.target.value );
			}
			if ( 'checkbox' === e.target.type && e.target.name && -1 !== e.target.name.indexOf( '[remove]' ) ) {
				e.target.closest( '.sbt-mrow' ).classList.toggle( 'sbt-mrow-removed', e.target.checked );
			}
		} );
		var addButton = document.getElementById( 'sbt-mrow-add' );
		var template = document.getElementById( 'sbt-mrow-template' );
		var nextIndex = 1000; // never collides with the 0..n indexes printed by PHP
		if ( addButton && template ) {
			addButton.addEventListener( 'click', function () {
				var holder = document.createElement( 'div' );
				holder.innerHTML = template.innerHTML.replace( /__i__/g, String( nextIndex++ ) );
				var r = holder.firstElementChild;
				wrap.appendChild( r );
				r.querySelector( '.sbt-mrow-title' ).focus();
			} );
		}
		var form = wrap.closest( 'form' );
		if ( form ) {
			form.addEventListener( 'submit', function () {
				var pos = 0;
				wrap.querySelectorAll( '.sbt-mrow .sbt-mrow-pos' ).forEach( function ( input ) {
					input.value = pos++;
				} );
			} );
		}
	} )();
} )();
