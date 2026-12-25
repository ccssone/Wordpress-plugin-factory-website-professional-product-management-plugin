( function () {
	'use strict';

	// ── 楼层展开（超出的卡片仍在 DOM 中，只是 CSS 折叠）──────────
	Array.prototype.forEach.call( document.querySelectorAll( '.gm-floor__toggle' ), function ( btn ) {
		btn.addEventListener( 'click', function () {
			var floor = btn.closest( '.gm-floor' );

			if ( ! floor ) {
				return;
			}

			var open = floor.classList.toggle( 'is-open' );
			var label = btn.getAttribute( 'data-label' );

			if ( ! label ) {
				label = btn.textContent;
				btn.setAttribute( 'data-label', label );
			}

			btn.textContent = open ? 'Show less' : label;
		} );
	} );

	var nav = document.querySelector( '.gm-subnav' );

	if ( ! nav ) {
		return;
	}

	var links = nav.querySelectorAll( '.gm-subnav__inner a' );
	var sections = [];

	Array.prototype.forEach.call( links, function ( link ) {
		var id = ( link.getAttribute( 'href' ) || '' ).replace( '#', '' );
		var el = id ? document.getElementById( id ) : null;

		if ( el ) {
			sections.push( { link: link, el: el } );
		} else {
			link.parentNode.removeChild( link );
		}
	} );

	if ( ! sections.length ) {
		return;
	}

	var ticking = false;

	function highlight() {
		var probe = window.innerHeight * 0.35;
		var current = sections[ 0 ];

		sections.forEach( function ( item ) {
			if ( item.el.getBoundingClientRect().top <= probe ) {
				current = item;
			}
		} );

		sections.forEach( function ( item ) {
			item.link.classList.toggle( 'is-active', current === item );
		} );
	}

	window.addEventListener(
		'scroll',
		function () {
			if ( ticking ) {
				return;
			}

			ticking = true;
			window.requestAnimationFrame( function () {
				highlight();
				ticking = false;
			} );
		},
		{ passive: true }
	);

	highlight();
} )();
