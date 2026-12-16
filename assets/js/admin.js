/**
 * Sponsor Manager admin scripts: confirmation for destructive links, sorting by dragging, copy buttons, import progress, display preview and the logo picker.
 */
( function () {
	'use strict';

	// Links and buttons with data-sponman-confirm ask before they act.
	document.addEventListener( 'click', function ( event ) {
		var target = event.target.closest( '[data-sponman-confirm]' );

		if ( target && ! window.confirm( target.getAttribute( 'data-sponman-confirm' ) ) ) {
			event.preventDefault();
		}
	} );

	// Lists with data-sponman-order are sorted by dragging or with the arrow buttons; the order of
	// the hidden fields in the page is what gets saved.
	( function () {
		var list = document.querySelector( '[data-sponman-order]' );
		var dragged = null;

		if ( ! list ) {
			return;
		}

		list.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-sponman-move]' );
			var item = button ? button.closest( 'li' ) : null;

			if ( ! item ) {
				return;
			}

			if ( 'up' === button.getAttribute( 'data-sponman-move' ) ) {
				if ( item.previousElementSibling ) {
					list.insertBefore( item, item.previousElementSibling );
				}
			} else if ( item.nextElementSibling ) {
				list.insertBefore( item.nextElementSibling, item );
			}

			button.focus();
		} );

		list.addEventListener( 'dragstart', function ( event ) {
			dragged = event.target.closest( 'li' );

			if ( dragged ) {
				dragged.classList.add( 'is-dragged' );
				event.dataTransfer.effectAllowed = 'move';
				// Firefox starts a drag only with data.
				event.dataTransfer.setData( 'text/plain', '' );
			}
		} );

		list.addEventListener( 'dragover', function ( event ) {
			var over = event.target.closest( 'li' );
			var box;

			if ( ! dragged ) {
				return;
			}

			event.preventDefault();

			if ( ! over || over === dragged || over.parentNode !== list ) {
				return;
			}

			box = over.getBoundingClientRect();
			list.insertBefore( dragged, event.clientY < box.top + box.height / 2 ? over : over.nextElementSibling );
		} );

		list.addEventListener( 'drop', function ( event ) {
			event.preventDefault();
		} );

		list.addEventListener( 'dragend', function () {
			if ( dragged ) {
				dragged.classList.remove( 'is-dragged' );
			}

			dragged = null;
		} );
	}() );

	// Buttons with data-sponman-copy copy the text of the field or element with that id.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-sponman-copy]' );
		var field = button ? document.getElementById( button.getAttribute( 'data-sponman-copy' ) ) : null;

		if ( ! field ) {
			return;
		}

		var done = function () {
			var label = button.textContent;

			button.textContent = button.getAttribute( 'data-copied' ) || label;
			window.setTimeout( function () {
				button.textContent = label;
			}, 2000 );
		};
		var text = 'value' in field ? field.value : field.textContent;
		var fallback = function () {
			// Selects the text, so it can at least be copied by hand.
			if ( field.select ) {
				field.focus();
				field.select();
			} else {
				var range = document.createRange();

				range.selectNodeContents( field );
				window.getSelection().removeAllRanges();
				window.getSelection().addRange( range );
			}

			try {
				if ( document.execCommand( 'copy' ) ) {
					done();
				}
			} catch ( error ) {
				// The text stays selected, so it can be copied by hand.
			}
		};

		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( text ).then( done, fallback );
		} else {
			fallback();
		}
	} );

	// Large imports: asks the server for one part after another and shows the progress.
	var importRun = document.querySelector( '[data-sponman-import-run]' );

	if ( importRun && window.fetch && window.FormData ) {
		var importBar = importRun.querySelector( 'progress' );
		var importStatus = importRun.querySelector( '[data-sponman-import-status]' );
		var importError = importRun.querySelector( '[data-sponman-import-error]' );
		var importExpired = importRun.querySelector( '[data-sponman-import-expired]' );
		var importOffset = parseInt( importRun.getAttribute( 'data-offset' ), 10 ) || 0;
		var importTotal = parseInt( importRun.getAttribute( 'data-total' ), 10 ) || 0;

		var showImportProgress = function () {
			importBar.value = importOffset;
			importStatus.textContent = importRun.getAttribute( 'data-status' )
				.replace( '%1$s', importOffset.toLocaleString() )
				.replace( '%2$s', importTotal.toLocaleString() );
		};

		var importStep = function () {
			var body = new window.FormData();

			body.append( 'action', importRun.getAttribute( 'data-action' ) );
			body.append( 'step_nonce', importRun.getAttribute( 'data-nonce' ) );
			body.append( 'offset', String( importOffset ) );
			importError.hidden = true;

			window.fetch( importRun.getAttribute( 'data-url' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					if ( 409 === response.status ) {
						importExpired.hidden = false;
						return null;
					}
					if ( ! response.ok ) {
						throw new Error( 'status ' + response.status );
					}
					return response.json();
				} )
				.then( function ( json ) {
					if ( null === json ) {
						return;
					}
					if ( ! json || ! json.success || ! json.data ) {
						throw new Error( 'unexpected answer' );
					}

					importOffset = parseInt( json.data.offset, 10 ) || 0;
					importTotal = parseInt( json.data.total, 10 ) || importTotal;
					showImportProgress();

					if ( json.data.done ) {
						window.location.assign( importRun.getAttribute( 'data-done-url' ) );
					} else {
						importStep();
					}
				} )
				.catch( function () {
					importError.hidden = false;
				} );
		};

		importRun.querySelector( '[data-sponman-import-retry]' ).addEventListener( 'click', importStep );
		showImportProgress();
		importStep();
	}

	// Live preview on the display form: sends the form to the server and shows the returned HTML.
	var previewForm = document.querySelector( '[data-sponman-preview-form]' );

	if ( previewForm && window.fetch && window.FormData ) {
		var canvas = previewForm.querySelector( '[data-sponman-preview]' );
		var timer = null;
		var latest = 0;

		var refresh = function () {
			var body = new window.FormData( previewForm );
			var request = ++latest;

			// The nonce of the save form must not be sent to the preview.
			body.delete( '_wpnonce' );
			body.delete( '_wp_http_referer' );
			body.append( 'action', previewForm.getAttribute( 'data-action' ) );
			body.append( 'preview_nonce', previewForm.getAttribute( 'data-nonce' ) );

			canvas.classList.add( 'is-loading' );

			window.fetch( previewForm.getAttribute( 'data-url' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					// Ignore answers that were overtaken by a newer change.
					if ( request === latest && result && result.success && result.data ) {
						canvas.innerHTML = result.data.html;
					}
				} )
				.catch( function () {} )
				.then( function () {
					if ( request === latest ) {
						canvas.classList.remove( 'is-loading' );
					}
				} );
		};

		var schedule = function ( event ) {
			// Name and short name do not change the preview.
			if ( event.target.name && -1 === event.target.name.indexOf( '[settings]' ) ) {
				return;
			}

			window.clearTimeout( timer );
			timer = window.setTimeout( refresh, 250 );
		};

		previewForm.addEventListener( 'input', schedule );
		previewForm.addEventListener( 'change', schedule );

		// Links in the preview must not leave the form.
		canvas.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a' ) ) {
				event.preventDefault();
			}
		} );
	}

	// Logo picker, backed by the WordPress media library.
	var picker = document.querySelector( '[data-sponman-logo]' );

	if ( ! picker ) {
		return;
	}

	var input = picker.querySelector( '[data-sponman-logo-input]' );
	var preview = picker.querySelector( '[data-sponman-logo-preview]' );
	var removeButton = picker.querySelector( '[data-sponman-logo-remove]' );
	var frame = null;

	picker.querySelector( '[data-sponman-logo-select]' ).addEventListener( 'click', function () {
		// The media library scripts load after this file, so they are looked up on click.
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		if ( ! frame ) {
			frame = window.wp.media( {
				title: picker.getAttribute( 'data-title' ),
				button: { text: picker.getAttribute( 'data-button' ) },
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				var size = attachment.sizes && ( attachment.sizes.medium || attachment.sizes.full );
				var image = document.createElement( 'img' );

				image.src = size ? size.url : attachment.url;
				image.alt = '';

				input.value = attachment.id;
				preview.replaceChildren( image );
				removeButton.hidden = false;
			} );
		}

		frame.open();
	} );

	removeButton.addEventListener( 'click', function () {
		input.value = '0';
		preview.replaceChildren();
		removeButton.hidden = true;
	} );
}() );
