/**
 * GM Homepage 前台交互。
 *
 * 原生 JS，不依赖任何库：
 * - Hero Slider：6 秒自动播放、箭头 / Dots / 触摸 / 键盘，悬停与切后台暂停；
 * - Product Tabs：点击与键盘切换，不刷新页面；
 * - 无 JS 时首张 Banner 与第一组产品仍然可读。
 */
( function () {
	'use strict';

	function ready( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	function qs( selector, root ) {
		return ( root || document ).querySelector( selector );
	}

	function qsa( selector, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) );
	}

	function initHero() {
		var hero = qs( '[data-gm-hero]' );
		var dataNode = qs( '[data-gm-hero-data]', hero || document );

		if ( ! hero || ! dataNode ) {
			return;
		}

		var slides;

		try {
			slides = JSON.parse( dataNode.textContent || '[]' );
		} catch ( error ) {
			return;
		}

		if ( ! Array.isArray( slides ) || slides.length < 2 ) {
			return;
		}

		var title = qs( '[data-gm-hero-title]', hero );
		var subheading = qs( '[data-gm-hero-subheading]', hero );
		var button = qs( '[data-gm-hero-button]', hero );
		var backgrounds = qsa( '[data-gm-slide-bg]', hero );
		var dots = qsa( '[data-gm-hero-dot]', hero );
		var prev = qs( '[data-gm-hero-prev]', hero );
		var next = qs( '[data-gm-hero-next]', hero );
		var current = 0;
		var timer = null;
		var paused = false;
		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var interval = ( window.gmHomepage && window.gmHomepage.autoPlay ) || 6000;

		function render( index ) {
			current = ( index + slides.length ) % slides.length;
			var slide = slides[ current ];

			if ( title ) {
				title.textContent = slide.heading || '';
			}

			if ( subheading ) {
				subheading.textContent = slide.subheading || '';
			}

			if ( button ) {
				if ( slide.button_text && slide.button_url ) {
					button.hidden = false;
					button.setAttribute( 'href', slide.button_url );
					button.innerHTML = '';
					button.appendChild( document.createTextNode( slide.button_text + ' ' ) );

					var arrow = document.createElement( 'span' );
					arrow.setAttribute( 'aria-hidden', 'true' );
					arrow.textContent = '→';
					button.appendChild( arrow );
				} else {
					button.hidden = true;
				}
			}

			backgrounds.forEach( function ( background, position ) {
				background.classList.toggle( 'is-active', position === current );
			} );

			dots.forEach( function ( dot, position ) {
				dot.classList.toggle( 'active', position === current );
				dot.setAttribute( 'aria-current', position === current ? 'true' : 'false' );
			} );
		}

		function stop() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
		}

		function start() {
			stop();

			if ( reduceMotion || paused || document.hidden || slides.length < 2 ) {
				return;
			}

			timer = window.setInterval( function () {
				render( current + 1 );
			}, interval );
		}

		function move( delta ) {
			render( current + delta );
			start();
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				move( -1 );
			} );
		}

		if ( next ) {
			next.addEventListener( 'click', function () {
				move( 1 );
			} );
		}

		dots.forEach( function ( dot, index ) {
			dot.addEventListener( 'click', function () {
				render( index );
				start();
			} );
		} );

		hero.addEventListener( 'mouseenter', function () {
			paused = true;
			stop();
		} );

		hero.addEventListener( 'mouseleave', function () {
			paused = false;
			start();
		} );

		hero.addEventListener( 'focusin', function () {
			paused = true;
			stop();
		} );

		hero.addEventListener( 'focusout', function () {
			paused = false;
			start();
		} );

		hero.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowLeft' === event.key ) {
				event.preventDefault();
				move( -1 );
			} else if ( 'ArrowRight' === event.key ) {
				event.preventDefault();
				move( 1 );
			}
		} );

		var touchStart = 0;
		var touchEnd = 0;

		hero.addEventListener(
			'touchstart',
			function ( event ) {
				touchStart = event.changedTouches[ 0 ].screenX;
				stop();
			},
			{ passive: true }
		);

		hero.addEventListener(
			'touchend',
			function ( event ) {
				touchEnd = event.changedTouches[ 0 ].screenX;

				if ( Math.abs( touchEnd - touchStart ) > 40 ) {
					move( touchEnd < touchStart ? 1 : -1 );
				}

				start();
			},
			{ passive: true }
		);

		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				stop();
			} else {
				start();
			}
		} );

		start();
	}

	function initProductTabs() {
		var root = qs( '[data-gm-products]' );

		if ( ! root ) {
			return;
		}

		var tabs = qsa( '[data-gm-product-tab]', root );
		var panels = qsa( '[data-gm-product-panel]', root );
		var viewAll = qs( '[data-gm-product-view-all]', root );
		var viewAllText = qs( '[data-gm-view-all-text]', root );

		if ( ! tabs.length || ! panels.length ) {
			return;
		}

		function activate( index ) {
			tabs.forEach( function ( tab, position ) {
				var on = position === index;
				tab.classList.toggle( 'active', on );
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.setAttribute( 'tabindex', on ? '0' : '-1' );
			} );

			panels.forEach( function ( panel, position ) {
				panel.classList.toggle( 'active', position === index );
			} );

			var tab = tabs[ index ];

			if ( viewAll && tab ) {
				if ( tab.dataset.viewAllUrl ) {
					viewAll.setAttribute( 'href', tab.dataset.viewAllUrl );
				}

				if ( viewAllText && tab.dataset.viewAllText ) {
					viewAllText.textContent = tab.dataset.viewAllText;
				}
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function () {
				activate( index );
			} );

			tab.addEventListener( 'keydown', function ( event ) {
				var target = null;

				if ( 'ArrowRight' === event.key ) {
					target = ( index + 1 ) % tabs.length;
				} else if ( 'ArrowLeft' === event.key ) {
					target = ( index - 1 + tabs.length ) % tabs.length;
				} else if ( 'Home' === event.key ) {
					target = 0;
				} else if ( 'End' === event.key ) {
					target = tabs.length - 1;
				}

				if ( null !== target ) {
					event.preventDefault();
					activate( target );
					tabs[ target ].focus();
				}
			} );
		} );

		var activeIndex = tabs.findIndex( function ( tab ) {
			return tab.classList.contains( 'active' );
		} );

		activate( activeIndex >= 0 ? activeIndex : 0 );
	}

	ready( function () {
		initHero();
		initProductTabs();
	} );
} )();
