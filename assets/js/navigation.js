( function () {
	'use strict';

	function initCopyButtons() {
		var buttons = document.querySelectorAll( '[data-copy-url]' );
		if ( ! buttons.length ) {
			return;
		}

		buttons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();

				var url = btn.getAttribute( 'data-copy-url' );
				if ( ! url ) {
					return;
				}

				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( url ).then( function () {
						showCopyFeedback( btn );
					} ).catch( function () {
						legacyCopy( url );
						showCopyFeedback( btn );
					} );
				} else {
					legacyCopy( url );
					showCopyFeedback( btn );
				}
			} );
		} );
	}

	function legacyCopy( text ) {
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.style.cssText = 'position:fixed;opacity:0;pointer-events:none;';
		document.body.appendChild( ta );
		ta.focus();
		ta.select();
		try {
			document.execCommand( 'copy' );
		} catch ( err ) {
			// Copy unavailable
		}
		document.body.removeChild( ta );
	}

	function createCheckIcon() {
		var markup =
			'<svg class="rp-icon mr-1" viewBox="0 0 448 512"' +
			' xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">' +
			'<path d="M438.6 105.4c12.5 12.5 12.5 32.8 0 45.3l-256 256c-12.5 12.5-32.8' +
			' 12.5-45.3 0l-128-128c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0L160' +
			' 338.7 393.4 105.4c12.5-12.5 32.8-12.5 45.3 0z"/></svg>';

		var holder = document.createElement( 'span' );
		holder.innerHTML = markup;

		return holder.firstChild;
	}

	function showCopyFeedback( btn ) {
		var originalNodes = [];
		btn.childNodes.forEach( function ( node ) {
			originalNodes.push( node.cloneNode( true ) );
		} );

		var icon = createCheckIcon();

		var label = document.createTextNode( 'Copied!' );

		btn.textContent = '';
		btn.appendChild( icon );
		btn.appendChild( label );
		btn.setAttribute( 'aria-label', 'Link copied to clipboard' );

		setTimeout( function () {
			btn.textContent = '';
			originalNodes.forEach( function ( node ) {
				btn.appendChild( node );
			} );
			btn.removeAttribute( 'aria-label' );
		}, 2000 );
	}

	function initStickyNavKeyboard() {
		var nav = document.querySelector( '.sticky-nav' );
		if ( ! nav ) {
			return;
		}

		nav.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				var focused = nav.querySelector( ':focus' );
				if ( focused ) {
					focused.blur();
				}
			}
		} );
	}

	function initSkipLink() {
		var skipLink = document.querySelector( '.skip-link' );
		if ( ! skipLink ) {
			return;
		}

		skipLink.addEventListener( 'click', function () {
			var targetId = skipLink.getAttribute( 'href' );
			if ( ! targetId || '#' !== targetId.charAt( 0 ) ) {
				return;
			}
			var target = document.getElementById( targetId.slice( 1 ) );
			if ( target ) {
				target.setAttribute( 'tabindex', '-1' );
				target.focus();
				target.addEventListener( 'blur', function onBlur() {
					target.removeAttribute( 'tabindex' );
					target.removeEventListener( 'blur', onBlur );
				} );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initCopyButtons();
		initStickyNavKeyboard();
		initSkipLink();
	} );

}() );
