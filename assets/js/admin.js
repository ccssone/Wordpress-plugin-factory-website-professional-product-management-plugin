/**
 * Product Management 后台交互。
 *
 * 不引入任何框架：原生 DOM + jQuery（WordPress 后台自带，wp.media 依赖它）。
 * 只做三件事：卖点增删、媒体选择、Product Type 变更提示。
 * 业务校验一律在服务端，前端不承担任何"可信"职责。
 */
( function () {
	'use strict';

	var strings = ( window.gmCoreAdmin && window.gmCoreAdmin.strings ) || {};

	function ready( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	// ── 卖点重复器 ────────────────────────────────────
	function initRepeaters() {
		document.querySelectorAll( '.gm-repeater' ).forEach( function ( root ) {
			var key = root.getAttribute( 'data-gm-repeater' );

			root.addEventListener( 'click', function ( event ) {
				var remove = event.target.closest( '.gm-repeater__remove' );

				if ( ! remove ) {
					return;
				}

				var row = remove.closest( '.gm-repeater__row' );

				if ( ! row ) {
					return;
				}

				// 至少留一行空的，避免界面消失。
				if ( root.querySelectorAll( '.gm-repeater__row' ).length <= 1 ) {
					var input = row.querySelector( 'input' );

					if ( input ) {
						input.value = '';
					}

					return;
				}

				row.remove();
			} );

			document.querySelectorAll( '.gm-repeater__add[data-target="' + key + '"]' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					var first = root.querySelector( '.gm-repeater__row' );

					if ( ! first ) {
						return;
					}

					var clone = first.cloneNode( true );
					var input = clone.querySelector( 'input' );

					if ( input ) {
						input.value = '';
					}

					root.appendChild( clone );
				} );
			} );
		} );
	}

	// ── 图库 ──────────────────────────────────────────
	function initGallery() {
		var root = document.querySelector( '[data-gm-media="gallery"]' );

		if ( ! root ) {
			return;
		}

		var hidden = root.querySelector( 'input[type="hidden"]' );
		var preview = root.querySelector( '.gm-media__preview' );

		function ids() {
			return ( hidden.value || '' )
				.split( ',' )
				.map( function ( value ) {
					return parseInt( value, 10 ) || 0;
				} )
				.filter( function ( value ) {
					return value > 0;
				} );
		}

		function setIds( list ) {
			hidden.value = Array.from( new Set( list ) ).join( ',' );
			render();
		}

		function render() {
			if ( ! preview ) {
				return;
			}

			preview.innerHTML = '';

			ids().forEach( function ( id ) {
				var figure = document.createElement( 'figure' );
				figure.className = 'gm-media__item';
				figure.setAttribute( 'data-id', String( id ) );

				var img = document.createElement( 'img' );
				img.alt = '';
				img.src =
					( window.gmCoreAdmin && window.gmCoreAdmin.placeholder ) ||
					'';

				// 用附件 ID 占位，真正的缩略图由服务端渲染（无 AJAX 查询）。
				figure.appendChild( img );

				var remove = document.createElement( 'button' );
				remove.type = 'button';
				remove.className = 'gm-media__remove';
				remove.textContent = '×';
				remove.addEventListener( 'click', function () {
					setIds(
						ids().filter( function ( value ) {
							return value !== id;
						} )
					);
				} );

				figure.appendChild( remove );
				preview.appendChild( figure );
			} );
		}

		var select = root.querySelector( '.gm-media__select' );

		if ( select ) {
			select.addEventListener( 'click', function () {
				if ( ! window.wp || ! window.wp.media ) {
					return;
				}

				var frame = window.wp.media( {
					title: strings.galleryTitle || 'Select images',
					library: { type: 'image' },
					multiple: 'add',
				} );

				frame.on( 'select', function () {
					var selection = frame.state().get( 'selection' ).toJSON();
					var list = ids();

					selection.forEach( function ( attachment ) {
						list.push( attachment.id );
					} );

					setIds( list );
				} );

				frame.open();
			} );
		}

		var clear = root.querySelector( '.gm-media__clear' );

		if ( clear ) {
			clear.addEventListener( 'click', function () {
				setIds( [] );
			} );
		}
	}

	// ── 规格书 ────────────────────────────────────────
	function initDatasheets() {
		var table = document.querySelector( '.gm-datasheet-table' );

		if ( ! table ) {
			return;
		}

		var tbody = table.querySelector( '.gm-datasheet-rows' );

		function template( id, filename ) {
			var row = document.createElement( 'tr' );
			row.className = 'gm-datasheet-row';
			row.innerHTML =
				'<td><code class="gm-datasheet-filename"></code>' +
				'<input type="hidden" name="gm_product[datasheets][attachment_id][]" value="" />' +
				'<button type="button" class="button-link gm-datasheet-pick">Replace</button></td>' +
				'<td><input type="text" class="gm-input" name="gm_product[datasheets][title][]" value="" /></td>' +
				'<td><input type="text" class="gm-input" size="6" name="gm_product[datasheets][version][]" value="" /></td>' +
				'<td><input type="text" class="gm-input" size="6" name="gm_product[datasheets][language][]" value="" /></td>' +
				'<td><select class="gm-input" name="gm_product[datasheets][status][]">' +
				'<option value="active">Active</option><option value="archived">Archived</option></select></td>' +
				'<td><button type="button" class="button-link gm-datasheet-remove">×</button></td>';

			row.querySelector( 'input[type="hidden"]' ).value = String( id );
			row.querySelector( '.gm-datasheet-filename' ).textContent = filename || '';
			row.querySelector( 'input[name="gm_product[datasheets][title][]"]' ).value = filename || '';

			return row;
		}

		function pick( onPick ) {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}

			var frame = window.wp.media( {
				title: strings.datasheetTitle || 'Select PDF',
				library: { type: 'application/pdf' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				onPick( attachment );
			} );

			frame.open();
		}

		table.addEventListener( 'click', function ( event ) {
			var remove = event.target.closest( '.gm-datasheet-remove' );

			if ( remove ) {
				var row = remove.closest( 'tr' );

				if ( row ) {
					row.remove();
				}

				return;
			}

			var replace = event.target.closest( '.gm-datasheet-pick' );

			if ( replace ) {
				var target = replace.closest( 'tr' );

				pick( function ( attachment ) {
					target.querySelector( 'input[type="hidden"]' ).value = String( attachment.id );
					target.querySelector( '.gm-datasheet-filename' ).textContent = attachment.filename || attachment.title || '';
				} );
			}
		} );

		var add = document.querySelector( '.gm-datasheet-add' );

		if ( add ) {
			add.addEventListener( 'click', function () {
				pick( function ( attachment ) {
					tbody.appendChild( template( attachment.id, attachment.filename || attachment.title ) );
				} );
			} );
		}
	}

	// ── Product Type 变更提示 ─────────────────────────
	function initTypeWarning() {
		var select = document.getElementById( 'gm-product-type' );

		if ( ! select ) {
			return;
		}

		var initial = select.value;

		select.addEventListener( 'change', function () {
			var existing = document.getElementById( 'gm-type-warning' );

			if ( select.value === initial ) {
				if ( existing ) {
					existing.remove();
				}

				return;
			}

			if ( existing ) {
				return;
			}

			var warning = document.createElement( 'div' );
			warning.id = 'gm-type-warning';
			warning.className = 'notice notice-warning inline';
			warning.innerHTML = '<p>' + ( strings.typeWarning || 'Product Type changed.' ) + '</p>';

			select.parentNode.appendChild( warning );
		} );
	}

	// ── Product Type 切换：只显示当前类型的参数字段 ──
	function initSpecGroups() {
		var select = document.getElementById( 'gm-product-type' );
		var groups = document.querySelectorAll( '[data-gm-type]' );

		if ( ! select || ! groups.length ) {
			return;
		}

		function apply() {
			groups.forEach( function ( group ) {
				if ( group.getAttribute( 'data-gm-type' ) === select.value ) {
					group.removeAttribute( 'hidden' );
				} else {
					group.setAttribute( 'hidden', 'hidden' );
				}
			} );
		}

		select.addEventListener( 'change', apply );
		apply();
	}

	// ── 通用附件选择器 ────────────────────────────────
	function initAttachments() {
		document.querySelectorAll( '[data-gm-attachment]' ).forEach( function ( root ) {
			var input = root.querySelector( 'input[type="hidden"]' );
			var preview = root.querySelector( '.gm-attachment__preview' );
			var selectBtn = root.querySelector( '.gm-attachment__select' );
			var clearBtn = root.querySelector( '.gm-attachment__clear' );
			var mediaType = root.getAttribute( 'data-media-type' ) || 'image';

			if ( ! input ) {
				return;
			}

			function setValue( id, html ) {
				input.value = id ? String( id ) : '0';

				if ( preview ) {
					preview.innerHTML = html || '';
				}
			}

			if ( selectBtn ) {
				selectBtn.addEventListener( 'click', function () {
					if ( ! window.wp || ! window.wp.media ) {
						return;
					}

					var frame = window.wp.media( {
						title: strings.attachTitle || 'Select file',
						library: mediaType ? { type: mediaType } : {},
						multiple: false,
					} );

					frame.on( 'select', function () {
						var file = frame.state().get( 'selection' ).first().toJSON();
						var html;

						if ( mediaType === 'image' ) {
							var url = ( file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url );
							html = '<img src="' + url + '" alt="" />';
						} else {
							html = '<code>' + ( file.filename || file.title || '' ) + '</code>';
						}

						setValue( file.id, html );
					} );

					frame.open();
				} );
			}

			if ( clearBtn ) {
				clearBtn.addEventListener( 'click', function () {
					setValue( 0, '' );
				} );
			}
		} );
	}

	ready( function () {
		initRepeaters();
		initGallery();
		initDatasheets();
		initTypeWarning();
		initSpecGroups();
		initAttachments();
	} );
} )();
