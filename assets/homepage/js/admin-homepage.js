/**
 * GM Homepage 后台交互。
 *
 * 不引入前端框架：原生 DOM + jQuery（WordPress 后台自带，wp.media 依赖它）。
 * 所有业务规则仍以服务端为准；这里只负责编辑体验与选择器。
 */
( function () {
	'use strict';

	var localized = window.gmHomeAdmin || {};
	var jsonNode = document.querySelector( '[data-gm-home-config]' );
	var jsonConfig = {};

	if ( jsonNode ) {
		try {
			jsonConfig = JSON.parse( jsonNode.textContent || '{}' );
		} catch ( error ) {
			jsonConfig = {};
		}
	}

	var config = Object.assign( {}, localized, jsonConfig );
	var strings = config.strings || {};
	var limits = Object.assign( { banners: 6, products: 4, objects: 8 }, config.limits || {} );
	var previewUrl = config.previewUrl || '';

	var form = document.querySelector( '[data-gm-home-form]' );
	var dirty = false;
	var submitting = false;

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

	function esc( value ) {
		return String( value == null ? '' : value )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function text( key, fallback ) {
		return strings[ key ] || fallback || '';
	}

	function markDirty() {
		if ( dirty ) {
			return;
		}

		dirty = true;

		qsa( '[data-gm-home-dirty]' ).forEach( function ( node ) {
			node.hidden = false;
		} );
	}

	function clearDirty() {
		dirty = false;

		qsa( '[data-gm-home-dirty]' ).forEach( function ( node ) {
			node.hidden = true;
		} );
	}

	// ── Tabs ─────────────────────────────────────────────
	function initTabs() {
		var tabs = qsa( '.gm-home-admin .tab[data-tab]' );
		var panes = qsa( '.gm-home-admin .tabpane' );
		var activeInput = qs( '[data-gm-active-tab]' );

		if ( ! tabs.length ) {
			return;
		}

		function activate( key ) {
			tabs.forEach( function ( tab ) {
				var on = tab.dataset.tab === key;
				tab.classList.toggle( 'active', on );
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );

			panes.forEach( function ( pane ) {
				pane.classList.toggle( 'active', pane.id === key );
			} );

			if ( activeInput ) {
				activeInput.value = key;
			}
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				activate( tab.dataset.tab );
			} );
		} );

		if ( activeInput && activeInput.value ) {
			activate( activeInput.value );
		}
	}

	// ── Dirty state ──────────────────────────────────────
	function initDirty() {
		if ( ! form ) {
			return;
		}

		form.addEventListener( 'input', markDirty );
		form.addEventListener( 'change', markDirty );

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( ! dirty || submitting ) {
				return undefined;
			}

			event.preventDefault();
			event.returnValue = '';
			return '';
		} );

		form.addEventListener( 'submit', function () {
			submitting = true;
		} );
	}

	// ── Repeatable items ─────────────────────────────────
	function replaceIndex( html, index ) {
		return String( html ).split( '__INDEX__' ).join( String( index ) );
	}

	function renumber( container ) {
		var items = qsa( '[data-gm-repeat-item]', container );

		items.forEach( function ( item, position ) {
			var number = position + 1;
			var label = qs( '[data-gm-index-label]', item );

			if ( label ) {
				label.textContent = ( number < 10 ? '0' : '' ) + number;
			}
		} );
	}

	function initRepeaters() {
		qsa( '[data-gm-repeat]' ).forEach( function ( container ) {
			var key = container.getAttribute( 'data-gm-repeat' );
			var template = qs( 'template[data-gm-template="' + key + '"]' );

			qsa( '[data-gm-add="' + key + '"]' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					if ( ! template ) {
						return;
					}

					var index = parseInt( container.getAttribute( 'data-gm-next' ) || '0', 10 );
					var wrapper = document.createElement( 'div' );
					wrapper.innerHTML = replaceIndex( template.innerHTML, index );
					var fragment = document.createDocumentFragment();

					while ( wrapper.firstChild ) {
						fragment.appendChild( wrapper.firstChild );
					}

					container.appendChild( fragment );
					container.setAttribute( 'data-gm-next', String( index + 1 ) );

					var items = qsa( '[data-gm-repeat-item]', container );
					var added = items[ items.length - 1 ];
					var sort = added ? qs( '[data-gm-sort-order]', added ) : null;

					if ( sort ) {
						sort.value = String( items.length );
					}

					renumber( container );
					initMedia( container );
					markDirty();
				} );
			} );
		} );

		document.addEventListener( 'click', function ( event ) {
			var remove = event.target.closest( '[data-gm-remove]' );

			if ( ! remove || ! document.querySelector( '.gm-home-admin' ) ) {
				return;
			}

			var item = remove.closest( '[data-gm-repeat-item]' );

			if ( ! item ) {
				return;
			}

			if ( ! window.confirm( text( 'confirmDelete', 'Delete this item?' ) ) ) {
				return;
			}

			var container = item.parentNode;
			item.remove();

			if ( container && container.matches && container.matches( '[data-gm-repeat]' ) ) {
				renumber( container );
			}

			markDirty();
		} );

		document.addEventListener( 'click', function ( event ) {
			var toggle = event.target.closest( '[data-gm-toggle]' );

			if ( ! toggle ) {
				return;
			}

			var panel = toggle.closest( '[data-gm-collapsible]' );

			if ( ! panel ) {
				return;
			}

			var collapsed = panel.classList.toggle( 'is-collapsed' );
			toggle.textContent = collapsed ? text( 'expand', 'Expand' ) : text( 'collapse', 'Collapse' );
		} );

		document.addEventListener( 'input', function ( event ) {
			var input = event.target;

			if ( ! input.name ) {
				return;
			}

			if ( ! /\[(name|heading|title)\]$/.test( input.name ) ) {
				return;
			}

			var item = input.closest( '[data-gm-repeat-item]' );
			var title = item ? qs( '[data-gm-item-title]', item ) : null;

			if ( title ) {
				title.textContent = input.value || text( 'newItem', 'New item' );
			}
		} );

		qsa( '[data-gm-repeat]' ).forEach( renumber );
	}

	// ── Media ────────────────────────────────────────────
	function initMedia( root ) {
		qsa( '.upload[data-gm-home-media]', root ).forEach( function ( upload ) {
			if ( upload.getAttribute( 'data-gm-media-ready' ) ) {
				return;
			}

			upload.setAttribute( 'data-gm-media-ready', '1' );

			var hidden = qs( 'input[type="hidden"]', upload );
			var preview = qs( '[data-gm-home-media-preview]', upload );
			var select = qs( '[data-gm-home-media-select]', upload );
			var clear = qs( '[data-gm-home-media-clear]', upload );
			var title = upload.getAttribute( 'data-gm-media-title' ) || 'Select image';

			if ( ! hidden || ! preview ) {
				return;
			}

			if ( select ) {
				select.addEventListener( 'click', function () {
					if ( ! window.wp || ! window.wp.media ) {
						window.alert( 'WordPress media library is not available on this page.' );
						return;
					}

					var frame = window.wp.media( {
						title: title,
						library: { type: 'image' },
						multiple: false,
					} );

					frame.on( 'select', function () {
						var attachment = frame.state().get( 'selection' ).first().toJSON();
						var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

						hidden.value = String( attachment.id );
						preview.innerHTML = '<img src="' + esc( url ) + '" alt="" />';
						markDirty();
					} );

					frame.open();
				} );
			}

			if ( clear ) {
				clear.addEventListener( 'click', function () {
					hidden.value = '0';
					preview.innerHTML = preview.getAttribute( 'data-gm-placeholder-html' ) || '';
					markDirty();
				} );
			}
		} );
	}

	// ── Status sync ──────────────────────────────────────
	function initStatusSync() {
		document.addEventListener( 'change', function ( event ) {
			var select = event.target.closest( '[data-gm-home-status-select]' );

			if ( ! select ) {
				return;
			}

			var scope = select.closest( '[data-gm-repeat-item]' ) || select.closest( '.panel' ) || select.closest( '.gm-home-admin' );
			var checkbox = scope ? qs( '[data-gm-home-status-checkbox]', scope ) : null;

			if ( checkbox ) {
				checkbox.checked = select.value === '1';
			}

			var tag = scope ? qs( '[data-gm-status-tag]', scope ) : null;

			if ( tag ) {
				tag.textContent = select.value === '1' ? 'Enabled' : 'Disabled';
				tag.classList.toggle( 'good', select.value === '1' );
			}

			markDirty();
		} );

		document.addEventListener( 'change', function ( event ) {
			var checkbox = event.target.closest( '[data-gm-home-status-checkbox]' );

			if ( ! checkbox ) {
				return;
			}

			var scope = checkbox.closest( '[data-gm-repeat-item]' ) || checkbox.closest( '.panel' ) || checkbox.closest( '.gm-home-admin' );
			var select = scope ? qs( '[data-gm-home-status-select]', scope ) : null;

			if ( select ) {
				select.value = checkbox.checked ? '1' : '0';
				select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
	}

	// ── Group selects + tables ───────────────────────────
	function emptyRow( colspan ) {
		return '<tr class="gm-home-empty-row"><td colspan="' + esc( colspan ) + '">' + esc( text( 'noSelection', 'No items selected yet.' ) ) + '</td></tr>';
	}

	function renumberTable( tbody ) {
		qsa( 'tr[data-gm-selected-row]', tbody ).forEach( function ( row, position ) {
			var cell = qs( '[data-gm-position]', row );

			if ( cell ) {
				cell.textContent = String( position + 1 );
			}
		} );
	}

	function updateObjectCount( tbody ) {
		var section = tbody.closest( 'section.tabpane' );
		var counter = section ? qs( '[data-gm-count]', section ) : null;

		if ( counter ) {
			counter.textContent = String( qsa( 'tr[data-gm-selected-row]', tbody ).length );
		}
	}

	function initGroupSelects() {
		document.addEventListener( 'focusin', function ( event ) {
			var select = event.target.closest( '[data-gm-group-select]' );

			if ( select ) {
				select.setAttribute( 'data-gm-previous', select.value );
			}
		} );

		document.addEventListener( 'change', function ( event ) {
			var select = event.target.closest( '[data-gm-group-select]' );

			if ( ! select ) {
				return;
			}

			var panel = select.closest( '[data-gm-repeat-item]' );
			var tbody = panel ? qs( 'tbody[data-gm-sortable="products"]', panel ) : null;
			var previous = select.getAttribute( 'data-gm-previous' ) || '0';
			var hasRows = tbody && qs( 'tr[data-gm-selected-row]', tbody );

			if ( hasRows && ! window.confirm( text( 'confirmGroup', 'Changing the Product Group will clear the selected products. Continue?' ) ) ) {
				select.value = previous;
				return;
			}

			if ( tbody ) {
				tbody.innerHTML = emptyRow( 4 );
			}

			var option = select.options[ select.selectedIndex ];
			var title = panel ? qs( '[data-gm-item-title]', panel ) : null;

			if ( title && option && option.value !== '0' ) {
				title.textContent = option.textContent.replace( /^[\s—\-]+/, '' ).replace( /\s*\(inactive\)\s*$/, '' );
			}

			select.setAttribute( 'data-gm-previous', select.value );
			markDirty();
		} );
	}

	function initTableActions() {
		document.addEventListener( 'click', function ( event ) {
			var move = event.target.closest( '[data-gm-move]' );

			if ( move ) {
				var row = move.closest( 'tr[data-gm-selected-row]' );

				if ( ! row ) {
					return;
				}

				if ( move.getAttribute( 'data-gm-move' ) === 'up' && row.previousElementSibling ) {
					row.parentNode.insertBefore( row, row.previousElementSibling );
				} else if ( move.getAttribute( 'data-gm-move' ) === 'down' && row.nextElementSibling ) {
					row.parentNode.insertBefore( row.nextElementSibling, row );
				}

				renumberTable( row.parentNode );
				markDirty();
				return;
			}

			var remove = event.target.closest( '[data-gm-remove-selected]' );

			if ( ! remove ) {
				return;
			}

			var selected = remove.closest( 'tr[data-gm-selected-row]' );

			if ( ! selected ) {
				return;
			}

			var body = selected.parentNode;
			selected.remove();

			if ( ! qs( 'tr[data-gm-selected-row]', body ) ) {
				body.innerHTML = emptyRow( body.closest( 'table' ).querySelectorAll( 'thead th' ).length );
			}

			renumberTable( body );
			updateObjectCount( body );
			markDirty();
		} );
	}

	// ── Table drag sorting ───────────────────────────────
	function initTableDrag() {
		var dragged = null;

		document.addEventListener( 'dragstart', function ( event ) {
			var row = event.target.closest( 'tr[data-gm-selected-row]' );

			if ( ! row ) {
				return;
			}

			dragged = row;
			row.classList.add( 'is-dragging' );

			if ( event.dataTransfer ) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', row.getAttribute( 'data-id' ) || '' );
			}
		} );

		document.addEventListener( 'dragover', function ( event ) {
			var tbody = event.target.closest( 'tbody[data-gm-sortable]' );

			if ( ! tbody || ! dragged ) {
				return;
			}

			event.preventDefault();

			var after = null;
			var rows = qsa( 'tr[data-gm-selected-row]', tbody ).filter( function ( row ) {
				return row !== dragged;
			} );

			rows.some( function ( row ) {
				var box = row.getBoundingClientRect();

				if ( event.clientY < box.top + box.height / 2 ) {
					after = row;
					return true;
				}

				return false;
			} );

			if ( after ) {
				tbody.insertBefore( dragged, after );
			} else {
				tbody.appendChild( dragged );
			}
		} );

		document.addEventListener( 'dragend', function () {
			if ( ! dragged ) {
				return;
			}

			var tbody = dragged.parentNode;
			dragged.classList.remove( 'is-dragging' );
			dragged = null;
			renumberTable( tbody );
			markDirty();
		} );

		document.addEventListener( 'mousedown', function ( event ) {
			var row = event.target.closest( 'tr[data-gm-selected-row]' );

			if ( row ) {
				row.setAttribute( 'draggable', 'true' );
			}
		} );
	}

	// ── Object picker ────────────────────────────────────
	var picker = {
		open: false,
		type: '',
		trigger: null,
		target: null,
		tbody: null,
		group: 0,
		max: 8,
		items: [],
		itemsById: new Map(),
		existingIds: [],
		selectedIds: new Set(),
		search: '',
		requestId: 0,
	};

	function pickerElements() {
		return {
			overlay: qs( '[data-gm-picker]' ),
			title: qs( '[data-gm-picker-title]' ),
			search: qs( '[data-gm-picker-search]' ),
			list: qs( '[data-gm-picker-list]' ),
			count: qs( '[data-gm-picker-count]' ),
			apply: qs( '[data-gm-picker-apply]' ),
			close: qs( '[data-gm-picker-close]' ),
			cancel: qs( '[data-gm-picker-cancel]' ),
		};
	}

	function pickerIcon( item, type ) {
		if ( item.thumbUrl ) {
			return '<img src="' + esc( item.thumbUrl ) + '" alt="" />';
		}

		if ( item.iconUrl ) {
			return '<img src="' + esc( item.iconUrl ) + '" alt="" />';
		}

		if ( type === 'certificates' && item.seal ) {
			return '<span class="cert-seal">' + esc( item.seal ) + '</span>';
		}

		return '<span class="tag">' + esc( ( item.title || '?' ).charAt( 0 ).toUpperCase() ) + '</span>';
	}

	function renderPickerList() {
		var els = pickerElements();
		var items = picker.items || [];

		if ( ! els.list ) {
			return;
		}

		if ( ! items.length ) {
			els.list.innerHTML = '<div class="gm-home-picker__empty">' + esc( text( 'noResults', 'No matching items found.' ) ) + '</div>';
		} else {
			els.list.innerHTML = items.map( function ( item ) {
				var checked = picker.selectedIds.has( String( item.id ) );
				var disabled = ! checked && picker.selectedIds.size >= picker.max;
				var meta = [];

				if ( item.model ) {
					meta.push( item.model );
				}

				if ( item.statusLabel ) {
					meta.push( item.statusLabel );
				}

				return (
					'<label class="gm-home-picker__item">' +
					'<input type="checkbox" value="' + esc( item.id ) + '"' + ( checked ? ' checked="checked"' : '' ) + ( disabled ? ' disabled="disabled"' : '' ) + ' />' +
					pickerIcon( item, picker.type ) +
					'<span class="gm-home-picker__item-title">' + esc( item.title ) + '</span>' +
					'<span class="gm-home-picker__item-meta">' + esc( meta.join( ' · ' ) ) + '</span>' +
					'</label>'
				);
			} ).join( '' );
		}

		if ( els.count ) {
			els.count.textContent = picker.selectedIds.size + ' / ' + picker.max + ' ' + text( 'selected', 'selected' );
		}
	}

	function fetchPickerItems() {
		var els = pickerElements();

		if ( ! els.list || ! window.jQuery ) {
			return;
		}

		var requestId = ++picker.requestId;
		els.list.innerHTML = '<div class="gm-home-picker__empty">' + esc( text( 'loading', 'Loading…' ) ) + '</div>';

		window.jQuery.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: config.ajaxAction,
				nonce: config.ajaxNonce,
				type: picker.type,
				group_id: picker.group,
				search: picker.search,
			},
		} ).done( function ( response ) {
			if ( requestId !== picker.requestId ) {
				return;
			}

			if ( ! response || ! response.success ) {
				els.list.innerHTML = '<div class="gm-home-picker__empty">' + esc( ( response && response.data && response.data.message ) || 'Request failed.' ) + '</div>';
				return;
			}

			picker.items = response.data.items || [];
			picker.itemsById = new Map( picker.items.map( function ( item ) {
				return [ String( item.id ), item ];
			} ) );
			renderPickerList();
		} ).fail( function () {
			if ( requestId === picker.requestId ) {
				els.list.innerHTML = '<div class="gm-home-picker__empty">Request failed. Please reload and try again.</div>';
			}
		} );
	}

	function openPicker( trigger ) {
		var type = trigger.getAttribute( 'data-gm-pick' );
		var els = pickerElements();

		if ( ! els.overlay ) {
			return;
		}

		picker.type = type;
		picker.trigger = trigger;
		picker.items = [];
		picker.itemsById = new Map();
		picker.search = '';

		if ( 'products' === type ) {
			var panel = trigger.closest( '[data-gm-repeat-item]' );
			var select = panel ? qs( '[data-gm-group-select]', panel ) : null;
			var group = select ? parseInt( select.value, 10 ) : 0;

			if ( ! group ) {
				window.alert( text( 'noGroup', 'Please select a Product Group first.' ) );
				return;
			}

			picker.target = panel;
			picker.tbody = panel.querySelector( 'tbody[data-gm-sortable="products"]' );
			picker.group = group;
			picker.max = limits.products;
			els.title.textContent = text( 'selectProducts', 'Select Products' );
		} else {
			var section = trigger.closest( 'section.tabpane' );
			var table = section ? section.querySelector( 'table[data-gm-selected-objects="' + type + '"]' ) : null;
			picker.target = section;
			picker.tbody = table ? table.querySelector( 'tbody' ) : null;
			picker.group = 0;
			picker.max = limits.objects;
			els.title.textContent = 'applications' === type
				? text( 'selectApplications', 'Select Applications' )
				: text( 'selectCertificates', 'Select Certificates' );
		}

		if ( ! picker.tbody ) {
			return;
		}

		picker.existingIds = qsa( 'tr[data-gm-selected-row]', picker.tbody ).map( function ( row ) {
			return String( row.getAttribute( 'data-id' ) );
		} );
		picker.selectedIds = new Set( picker.existingIds );
		picker.open = true;

		els.overlay.hidden = false;
		els.search.value = '';
		renderPickerList();
		fetchPickerItems();
		els.search.focus();
	}

	function closePicker() {
		var els = pickerElements();

		if ( els.overlay ) {
			els.overlay.hidden = true;
		}

		picker.open = false;
	}

	function rowHtmlProduct( index, item ) {
		return (
			'<tr data-gm-selected-row data-id="' + esc( item.id ) + '">' +
			'<td><span class="gm-drag" aria-hidden="true">⠿</span><span data-gm-position></span></td>' +
			'<td><strong>' + esc( item.title ) + '</strong>' +
			( item.model ? '<div class="muted-small">' + esc( item.model ) + '</div>' : '' ) +
			'<input type="hidden" name="gm_homepage[products][groups][' + index + '][product_ids][]" value="' + esc( item.id ) + '" /></td>' +
			'<td><span class="tag good">' + esc( item.statusLabel || 'Published' ) + ' · ' + esc( text( 'linkStatus', 'Linked' ) ) + '</span></td>' +
			'<td class="gm-home-row-actions">' +
			'<button type="button" class="button button-small" data-gm-move="up" aria-label="' + esc( text( 'moveUp', 'Move up' ) ) + '">↑</button>' +
			'<button type="button" class="button button-small" data-gm-move="down" aria-label="' + esc( text( 'moveDown', 'Move down' ) ) + '">↓</button>' +
			'<button type="button" class="button button-small button-link-delete" data-gm-remove-selected>' + esc( text( 'remove', 'Remove' ) ) + '</button>' +
			'</td></tr>'
		);
	}

	function rowHtmlObject( type, item ) {
		var name = 'applications' === type
			? 'gm_homepage[applications][featured_ids][]'
			: 'gm_homepage[certifications][featured_ids][]';
		var icon = '';

		if ( item.iconUrl ) {
			icon = '<img class="gm-home-object-icon" src="' + esc( item.iconUrl ) + '" alt="" />';
		} else if ( 'certificates' === type ) {
			icon = '<span class="cert-seal">' + esc( item.seal || '?' ) + '</span>';
		} else {
			icon = '<span class="gm-home-object-icon gm-home-object-icon--svg">◇</span>';
		}

		return (
			'<tr data-gm-selected-row data-id="' + esc( item.id ) + '">' +
			'<td><span class="gm-drag" aria-hidden="true">⠿</span><span data-gm-position></span></td>' +
			'<td>' + icon + '</td>' +
			'<td><strong>' + esc( item.title ) + '</strong><input type="hidden" name="' + name + '" value="' + esc( item.id ) + '" /></td>' +
			'<td><span class="tag ' + ( item.status === 'publish' ? 'good' : 'warn' ) + '">' + esc( item.statusLabel || item.status || '' ) + '</span></td>' +
			'<td class="gm-home-row-actions">' +
			'<button type="button" class="button button-small" data-gm-move="up" aria-label="' + esc( text( 'moveUp', 'Move up' ) ) + '">↑</button>' +
			'<button type="button" class="button button-small" data-gm-move="down" aria-label="' + esc( text( 'moveDown', 'Move down' ) ) + '">↓</button>' +
			'<button type="button" class="button button-small button-link-delete" data-gm-remove-selected>' + esc( text( 'remove', 'Remove' ) ) + '</button>' +
			'</td></tr>'
		);
	}

	function applyPicker() {
		if ( ! picker.tbody ) {
			return;
		}

		var existingRows = new Map();
		qsa( 'tr[data-gm-selected-row]', picker.tbody ).forEach( function ( row ) {
			existingRows.set( String( row.getAttribute( 'data-id' ) ), row );
		} );

		var order = picker.existingIds.filter( function ( id ) {
			return picker.selectedIds.has( id );
		} );

		picker.selectedIds.forEach( function ( id ) {
			if ( -1 === order.indexOf( id ) ) {
				order.push( id );
			}
		} );

		var index = picker.target ? picker.target.getAttribute( 'data-gm-index' ) : '0';
		var html = '';

		order.forEach( function ( id ) {
			var existing = existingRows.get( id );
			var item = picker.itemsById.get( id );

			if ( existing ) {
				html += existing.outerHTML;
				return;
			}

			if ( ! item ) {
				return;
			}

			html += 'products' === picker.type ? rowHtmlProduct( index, item ) : rowHtmlObject( picker.type, item );
		} );

		picker.tbody.innerHTML = html || emptyRow( 'products' === picker.type ? 4 : 5 );
		renumberTable( picker.tbody );
		updateObjectCount( picker.tbody );
		markDirty();
		closePicker();
	}

	function initPickers() {
		var els = pickerElements();

		document.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '[data-gm-pick]' );

			if ( trigger ) {
				event.preventDefault();
				openPicker( trigger );
			}
		} );

		if ( ! els.overlay ) {
			return;
		}

		if ( els.close ) {
			els.close.addEventListener( 'click', closePicker );
		}

		if ( els.cancel ) {
			els.cancel.addEventListener( 'click', closePicker );
		}

		if ( els.apply ) {
			els.apply.addEventListener( 'click', applyPicker );
		}

		els.overlay.addEventListener( 'click', function ( event ) {
			if ( event.target === els.overlay ) {
				closePicker();
			}
		} );

		if ( els.list ) {
			els.list.addEventListener( 'change', function ( event ) {
				var checkbox = event.target.closest( 'input[type="checkbox"]' );

				if ( ! checkbox ) {
					return;
				}

				var id = String( checkbox.value );

				if ( checkbox.checked ) {
					if ( picker.selectedIds.size >= picker.max ) {
						checkbox.checked = false;
						window.alert( 'products' === picker.type ? text( 'maxProducts', 'At most 4 products.' ) : text( 'maxObjects', 'At most 8 items.' ) );
						return;
					}

					picker.selectedIds.add( id );
				} else {
					picker.selectedIds.delete( id );
				}

				renderPickerList();
				// 重新渲染会丢失焦点/滚动位置；只更新计数和禁用态也可以，但这里保持简单。
			} );
		}

		var timer = null;

		if ( els.search ) {
			els.search.addEventListener( 'input', function () {
				clearTimeout( timer );
				timer = setTimeout( function () {
					picker.search = els.search.value;
					fetchPickerItems();
				}, 300 );
			} );
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && picker.open ) {
				closePicker();
			}
		} );
	}

	// ── Icon picker ─────────────────────────────────────
	function initIconPicker() {
		var picker = qs( '[data-gm-icon-picker]' );

		if ( ! picker ) {
			return;
		}

		var activeField = null;
		var iconMap = {};

		qsa( '[data-gm-icon-option]', picker ).forEach( function ( option ) {
			var key = option.getAttribute( 'data-gm-icon-option' );
			var svg = qs( '.gm-home-icon-picker__svg', option );

			if ( key && svg ) {
				iconMap[ key ] = svg.innerHTML;
			}
		} );

		function findField( node ) {
			return node ? node.closest( '[data-gm-icon-field]' ) : null;
		}

		function isTextIcon( value ) {
			return String( value ).length <= 2 && /[^\x20-\x7E]/.test( String( value ) );
		}

		function setValue( field, value ) {
			var input = qs( '[data-gm-icon-input]', field );
			var preview = qs( '[data-gm-icon-preview]', field );
			var keyNode = qs( '[data-gm-icon-key]', field );
			var custom = qs( '[data-gm-icon-custom-input]', field );
			var str = String( value == null ? '' : value );

			if ( input ) {
				input.value = str;
			}

			if ( keyNode ) {
				keyNode.textContent = str || text( 'iconDefault', 'battery (default)' );
			}

			if ( preview ) {
				if ( iconMap[ str ] ) {
					preview.innerHTML = iconMap[ str ];
				} else if ( str && isTextIcon( str ) ) {
					preview.innerHTML = '<span class="gm-home-icon gm-home-icon--text" aria-hidden="true">' + esc( str ) + '</span>';
				} else {
					preview.innerHTML = iconMap.battery || '';
				}
			}

			if ( custom && custom.value !== str && ! isTextIcon( str ) ) {
				custom.value = '';
			}

			markDirty();
		}

		function open( field ) {
			var input = qs( '[data-gm-icon-input]', field );
			var current = input ? input.value : '';

			activeField = field;

			qsa( '[data-gm-icon-option]', picker ).forEach( function ( option ) {
				option.classList.toggle( 'is-active', option.getAttribute( 'data-gm-icon-option' ) === current );
			} );

			picker.hidden = false;

			var target = qs( '.gm-home-icon-picker__option.is-active', picker );

			if ( target && target.scrollIntoView ) {
				target.scrollIntoView( { block: 'nearest' } );
			}
		}

		function close() {
			picker.hidden = true;
			activeField = null;
		}

		document.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-gm-icon-choose]' ) ) {
				var field = findField( event.target.closest( '[data-gm-icon-choose]' ) );

				if ( field ) {
					open( field );
				}

				return;
			}

			if ( event.target.closest( '[data-gm-icon-custom-toggle]' ) ) {
				var customField = findField( event.target.closest( '[data-gm-icon-custom-toggle]' ) );
				var customInput = customField ? qs( '[data-gm-icon-custom-input]', customField ) : null;

				if ( customInput ) {
					customInput.hidden = ! customInput.hidden;

					if ( ! customInput.hidden ) {
						customInput.focus();
						customInput.select();
					}
				}

				return;
			}

			var option = event.target.closest( '[data-gm-icon-option]' );

			if ( option && ! picker.hidden && activeField ) {
				setValue( activeField, option.getAttribute( 'data-gm-icon-option' ) || '' );
				close();
				return;
			}

			if ( event.target.closest( '[data-gm-icon-picker-close]' ) || event.target.closest( '[data-gm-icon-picker-cancel]' ) ) {
				close();
				return;
			}

			if ( event.target === picker ) {
				close();
			}
		} );

		document.addEventListener( 'input', function ( event ) {
			var input = event.target && event.target.closest ? event.target.closest( '[data-gm-icon-custom-input]' ) : null;

			if ( ! input ) {
				return;
			}

			var field = findField( input );

			if ( ! field ) {
				return;
			}

			var value = String( input.value || '' ).slice( 0, 2 );

			if ( input.value !== value ) {
				input.value = value;
			}

			setValue( field, value );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! picker.hidden ) {
				close();
			}
		} );
	}

	// ── Preview ──────────────────────────────────────────
	function initPreview() {
		var modal = qs( '[data-gm-home-preview-modal]' );
		var flag = qs( '[data-gm-preview-flag]' );

		function openSaved() {
			if ( previewUrl ) {
				window.open( previewUrl, '_blank', 'noopener' );
			}
		}

		qsa( '[data-gm-home-preview]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( dirty && modal ) {
					modal.hidden = false;
					return;
				}

				openSaved();
			} );
		} );

		if ( ! modal ) {
			return;
		}

		var saved = qs( '[data-gm-preview-saved]', modal );
		var save = qs( '[data-gm-preview-save]', modal );
		var cancel = qs( '[data-gm-preview-cancel]', modal );

		if ( saved ) {
			saved.addEventListener( 'click', function () {
				modal.hidden = true;
				openSaved();
			} );
		}

		if ( cancel ) {
			cancel.addEventListener( 'click', function () {
				modal.hidden = true;
			} );
		}

		if ( save ) {
			save.addEventListener( 'click', function () {
				if ( ! form ) {
					return;
				}

				if ( flag ) {
					flag.value = '1';
				}

				submitting = true;
				form.submit();
			} );
		}

		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				modal.hidden = true;
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! modal.hidden ) {
				modal.hidden = true;
			}
		} );
	}

	// ── Boot ─────────────────────────────────────────────
	ready( function () {
		initTabs();
		initDirty();
		initMedia( document );
		initRepeaters();
		initStatusSync();
		initGroupSelects();
		initTableActions();
		initTableDrag();
		initPickers();
		initIconPicker();
		initPreview();
	} );
} )();
