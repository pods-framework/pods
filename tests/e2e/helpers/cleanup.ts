import type { Page } from '@playwright/test';
import { removeViewFixture } from './blocks';
import type { JourneyState } from './journey-state';

async function acceptConfirmDialogs( page: Page ): Promise<void> {
	page.once( 'dialog', async ( dialog ) => {
		try {
			await dialog.accept();
		} catch {
			/*
			 * Teardown may register multiple one-shot listeners; a dialog can be
			 * accepted by an earlier handler or auto-dismissed before this runs.
			 */
		}
	} );
}

export async function deletePostById( page: Page, postId: string | null ): Promise<void> {
	if ( ! postId ) {
		return;
	}

	await page.goto( `/wp-admin/post.php?post=${ postId }&action=edit`, { waitUntil: 'domcontentloaded' } );

	const moveToTrash = page.getByRole( 'button', { name: /Move to trash/i } )
		.or( page.locator( 'a.submitdelete, #delete-action a' ) )
		.first();

	if ( ! await moveToTrash.count() ) {
		/*
		 * Fallback: posts list trash link.
		 */
		await page.goto( `/wp-admin/edit.php?s=${ postId }`, { waitUntil: 'domcontentloaded' } );
		const row = page.locator( `#post-${ postId }, tr.type-post, tr` ).filter( { hasText: postId } ).first();
		if ( await row.count() ) {
			await acceptConfirmDialogs( page );
			await row.locator( 'a.submitdelete, .trash a' ).first().click( { force: true } );
		}
		return;
	}

	await acceptConfirmDialogs( page );
	await moveToTrash.click();
	await page.waitForURL( /edit\.php|deleted|trashed/i, { timeout: 60_000 } ).catch( () => undefined );
}

export async function deletePodByName( page: Page, podName: string ): Promise<void> {
	await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );

	const row = page.locator( 'table.wp-list-table tbody tr' ).filter( {
		hasText: new RegExp( `\\b${ podName }\\b`, 'i' ),
	} ).first();

	if ( ! await row.count() ) {
		return;
	}

	await row.hover();
	await acceptConfirmDialogs( page );

	const deleteLink = row.locator( 'a' ).filter( { hasText: /^Delete$/i } ).first();
	if ( await deleteLink.count() ) {
		await deleteLink.click();
	} else {
		/*
		 * Some Pods UI builds nest delete under row actions with a confirm URL.
		 */
		const href = await row.locator( 'a[href*="action=delete_pod"], a[href*="delete_pod"]' ).first().getAttribute( 'href' );
		if ( href ) {
			await page.goto( href, { waitUntil: 'domcontentloaded' } );
		}
	}

	await page.locator( '.updated, .notice-success' ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} ).catch( () => undefined );
}

export async function deletePodById( page: Page, podId: string | null, fallbackName?: string ): Promise<void> {
	if ( ! podId && ! fallbackName ) {
		return;
	}

	if ( fallbackName ) {
		await deletePodByName( page, fallbackName );
		return;
	}

	await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );
	const row = page.locator( `tr[id="item-row-${ podId }"], tr` ).filter( {
		has: page.locator( `a[href*="id=${ podId }"]` ),
	} ).first();

	if ( ! await row.count() ) {
		return;
	}

	await row.hover();
	await acceptConfirmDialogs( page );
	const deleteLink = row.locator( 'a' ).filter( { hasText: /^Delete$/i } ).first();
	if ( await deleteLink.count() ) {
		await deleteLink.click();
	}
}

export async function hygieneCleanup( page: Page ): Promise<void> {
	await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );

	for ( let safety = 0; safety < 20; safety += 1 ) {
		const e2eRow = page.locator( 'table.wp-list-table tbody tr' ).filter( {
			hasText: /e2e_item_\d+/i,
		} ).first();

		if ( ! await e2eRow.count() ) {
			break;
		}

		const nameText = await e2eRow.innerText();
		const match = nameText.match( /e2e_item_\d+/i );
		if ( ! match ) {
			break;
		}

		await deletePodByName( page, match[ 0 ] );
		await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );
	}
}

export async function teardownJourney( page: Page, state: JourneyState ): Promise<void> {
	await deletePostById( page, state.pageId );
	await deletePostById( page, state.cptPostId );
	await deletePostById( page, state.relatedPostId );

	await deletePodByName( page, state.cptName );

	if ( state.extendedPostCreatedByUs ) {
		await deletePodByName( page, 'post' );
	}

	removeViewFixture( state );

	state.pageId = null;
	state.cptPostId = null;
	state.relatedPostId = null;
	state.cptPodId = null;
	state.extendedPostPodId = null;
	state.pageUrl = null;
}
