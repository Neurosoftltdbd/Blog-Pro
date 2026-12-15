/* Blog Pro — drives the "Optimize Existing Images" admin page. */
(function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var startBtn   = document.getElementById( 'blogpro-optimize-start' );
		var wrap       = document.getElementById( 'blogpro-optimize-progress' );
		var bar        = document.getElementById( 'blogpro-optimize-bar' );
		var status     = document.getElementById( 'blogpro-optimize-status' );
		if ( ! startBtn ) return;

		var cfg = window.blogproOptimize || {};
		var offset = 0, total = 0, webpTotal = 0, fieldsTotal = 0;

		function postForm( action, extra ) {
			var body = new URLSearchParams( Object.assign( { action: action, nonce: cfg.nonce }, extra || {} ) );
			return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } );
		}

		function runBatch() {
			postForm( 'blogpro_optimize_batch', { offset: offset, batch: cfg.batch } ).then( function ( res ) {
				if ( ! res.success ) {
					status.textContent = cfg.i18n.error;
					return;
				}
				offset      += res.data.processed;
				webpTotal   += res.data.webp;
				fieldsTotal += ( res.data.fields || 0 );

				var pct = total > 0 ? Math.min( 100, Math.round( ( offset / total ) * 100 ) ) : 100;
				bar.style.width = pct + '%';
				status.textContent = cfg.i18n.progress
					.replace( '%1$d', offset )
					.replace( '%2$d', total )
					.replace( '%3$d', webpTotal )
					.replace( '%4$d', fieldsTotal );

				if ( res.data.more && offset < total ) {
					runBatch();
				} else {
					bar.style.width = '100%';
					status.textContent = cfg.i18n.done;
					startBtn.disabled = false;
					startBtn.textContent = startBtn.dataset.originalLabel;
				}
			} ).catch( function () {
				status.textContent = cfg.i18n.error;
			} );
		}

		startBtn.addEventListener( 'click', function () {
			startBtn.disabled = true;
			startBtn.dataset.originalLabel = startBtn.textContent;
			startBtn.textContent = cfg.i18n.start;
			wrap.style.display = 'block';
			offset = 0;
			webpTotal = 0;
			fieldsTotal = 0;
			bar.style.width = '0%';
			status.textContent = cfg.i18n.start;

			postForm( 'blogpro_optimize_count' ).then( function ( res ) {
				total = res.success ? res.data.total : 0;
				if ( total === 0 ) {
					status.textContent = cfg.i18n.done;
					startBtn.disabled = false;
					startBtn.textContent = startBtn.dataset.originalLabel;
					return;
				}
				runBatch();
			} );
		} );

		/* --- Convert Originals to WebP button --- */
		var convertBtn    = document.getElementById( 'blogpro-convert-start' );
		var convertStatus = document.getElementById( 'blogpro-convert-status' );
		if ( convertBtn ) {
			convertBtn.addEventListener( 'click', function () {
				if ( ! window.confirm( 'Convert all original images to WebP and delete the originals? This cannot be undone.' ) ) return;
				var cursor = 0, converted = 0, failed = 0;
				convertBtn.disabled = true;
				convertStatus.style.display = 'block';

				( function step() {
					postForm( 'blogpro_convert_originals', { cursor: cursor } ).then( function ( res ) {
						if ( ! res.success ) {
							convertStatus.textContent = cfg.i18n.error;
							convertBtn.disabled = false;
							return;
						}
						cursor     = res.data.cursor;
						converted += res.data.converted;
						failed    += res.data.failed;
						convertStatus.textContent = 'Converted ' + converted + ', failed ' + failed + ', remaining ' + res.data.remaining + '…';
						if ( res.data.more ) {
							step();
						} else {
							convertBtn.disabled = false;
							convertStatus.textContent = 'Finished. Converted ' + converted + ', failed ' + failed + '.';
						}
					} ).catch( function () {
						convertStatus.textContent = cfg.i18n.error;
						convertBtn.disabled = false;
					} );
				} )();
			} );
		}

		/* --- Cleanup Orphaned Files button --- */
		var cleanupBtn    = document.getElementById( 'blogpro-cleanup-start' );
		var cleanupStatus = document.getElementById( 'blogpro-cleanup-status' );
		if ( cleanupBtn ) {
			cleanupBtn.addEventListener( 'click', function () {
				cleanupBtn.disabled = true;
				cleanupBtn.textContent = 'Scanning…';
				cleanupStatus.style.display = 'block';
				cleanupStatus.textContent = 'Scanning uploads directory for orphaned files…';

				// Dry-run preview first; only delete after confirmation.
				postForm( 'blogpro_cleanup_orphans', { dry_run: 1 } ).then( function ( res ) {
					if ( ! res.success ) {
						cleanupBtn.disabled = false;
						cleanupBtn.textContent = 'Cleanup Orphans';
						cleanupStatus.textContent = 'Cleanup failed. Please try again.';
						return null;
					}
					cleanupStatus.textContent = res.data.message;
					if ( ! res.data.removed || ! window.confirm( 'Permanently delete the orphaned files from the preview above? This cannot be undone.' ) ) {
						cleanupBtn.disabled = false;
						cleanupBtn.textContent = 'Cleanup Orphans';
						return null;
					}
					cleanupBtn.textContent = 'Cleaning…';
					return postForm( 'blogpro_cleanup_orphans' ).then( function ( res2 ) {
						cleanupBtn.disabled = false;
						cleanupBtn.textContent = 'Cleanup Orphans';
						cleanupStatus.textContent = res2 && res2.success ? res2.data.message : 'Cleanup failed. Please try again.';
					} );
				} ).catch( function () {
					cleanupBtn.disabled = false;
					cleanupBtn.textContent = 'Cleanup Orphans';
					cleanupStatus.textContent = 'Something went wrong. Please try again.';
				} );
			} );
		}
	} );
})();
