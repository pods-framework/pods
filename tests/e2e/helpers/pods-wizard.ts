import type { Page } from '@playwright/test';
import type { JourneyState } from './journey-state';

async function waitForEditPod( page: Page ): Promise<string> {
	await page.waitForURL( /page=pods.*action=edit/, { timeout: 120_000 } );
	const url = new URL( page.url() );
	const id = url.searchParams.get( 'id' );
	if ( ! id ) {
		throw new Error( `Expected pod edit URL with id, got: ${ page.url() }` );
	}
	await page.locator( '.pods-field-list, #pods-meta-box, .pods-admin' ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} );
	return id;
}

export async function findPodEditUrlByName( page: Page, podName: string ): Promise<string | null> {
	await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );

	const row = page.locator( 'table.wp-list-table tbody tr' ).filter( {
		hasText: new RegExp( `\\b${ podName }\\b` ),
	} ).first();

	if ( ! await row.count() ) {
		return null;
	}

	const href = await row.locator( 'a[href*="action=edit"]' ).first().getAttribute( 'href' );
	return href;
}

export async function createCustomPostTypePod( page: Page, state: JourneyState ): Promise<void> {
	await page.goto( '/wp-admin/admin.php?page=pods-add-new', { waitUntil: 'domcontentloaded' } );
	await page.locator( '#pods-wizard-box' ).waitFor( { state: 'visible' } );

	await page.locator( 'a[href="#pods-wizard-create"][data-opt="create"]' ).click();
	await page.locator( '#pods-wizard-create' ).waitFor( { state: 'visible' } );

	const podType = page.locator( '#pods-form-ui-create-pod-type' );
	if ( await podType.count() ) {
		await podType.selectOption( 'post_type' );
	}

	await page.locator( '#pods-form-ui-create-label-singular' ).fill( state.cptSingular );
	await page.locator( '#pods-form-ui-create-label-plural' ).fill( state.cptPlural );

	const publiclyQueryable = page.locator( '#pods-form-ui-create-publicly-queryable' );
	if ( await publiclyQueryable.count() ) {
		const id = await publiclyQueryable.getAttribute( 'id' );
		const label = id ? page.locator( `label[for="${ id }"]` ).first() : null;
		if ( label && await label.count() ) {
			await label.click( { force: true } );
		} else {
			await publiclyQueryable.evaluate( ( el ) => {
				( el as HTMLInputElement ).click();
			} );
		}
	}

	const nameField = page.locator( '#pods-form-ui-create-name' );
	if ( await nameField.isVisible().catch( () => false ) ) {
		await nameField.fill( state.cptName );
	} else {
		const advanced = page.locator( '.pods-advanced-toggle' ).first();
		if ( await advanced.count() ) {
			await advanced.click();
			await nameField.waitFor( { state: 'visible' } );
			await nameField.fill( state.cptName );
		}
	}

	await page.locator( '#pods-wizard-next' ).click();
	state.cptPodId = await waitForEditPod( page );
}

export async function extendPostPod( page: Page, state: JourneyState ): Promise<void> {
	await page.goto( '/wp-admin/admin.php?page=pods-add-new', { waitUntil: 'domcontentloaded' } );
	await page.locator( '#pods-wizard-box' ).waitFor( { state: 'visible' } );

	const quickAction = page.locator( '#pods-wizard-quick-action-post_type-post' );
	if ( await quickAction.count() ) {
		state.extendedPostCreatedByUs = true;
		await quickAction.click();
		state.extendedPostPodId = await waitForEditPod( page );
		return;
	}

	/*
	 * If Posts is already extended on this site, open the existing pod instead of
	 * trying to extend again (and avoid deleting a pre-existing Post pod on teardown).
	 */
	const existingEditUrl = await findPodEditUrlByName( page, 'post' );
	if ( existingEditUrl ) {
		state.extendedPostCreatedByUs = false;
		await page.goto( existingEditUrl, { waitUntil: 'domcontentloaded' } );
		state.extendedPostPodId = await waitForEditPod( page );
		return;
	}

	await page.goto( '/wp-admin/admin.php?page=pods-add-new', { waitUntil: 'domcontentloaded' } );
	await page.locator( 'a[href="#pods-wizard-extend"][data-opt="extend"]' ).click();
	await page.locator( '#pods-wizard-extend' ).waitFor( { state: 'visible' } );
	await page.locator( '#pods-form-ui-extend-pod-type' ).selectOption( 'post_type' );

	const postTypeSelect = page.locator( '#pods-form-ui-extend-post-type' );
	await postTypeSelect.waitFor( { state: 'visible' } );
	const options = await postTypeSelect.locator( 'option' ).evaluateAll( ( els ) =>
		els.map( ( el ) => ( el as HTMLOptionElement ).value ),
	);
	if ( ! options.includes( 'post' ) ) {
		throw new Error( `Unable to extend Post; available post types: ${ options.join( ', ' ) }` );
	}

	state.extendedPostCreatedByUs = true;
	await postTypeSelect.selectOption( 'post' );
	await page.locator( '#pods-wizard-next' ).click();
	state.extendedPostPodId = await waitForEditPod( page );
}

export async function openPodEditById( page: Page, podId: string ): Promise<void> {
	await page.goto( `/wp-admin/admin.php?page=pods&action=edit&id=${ podId }`, {
		waitUntil: 'domcontentloaded',
	} );
	await page.locator( '.pods-field-list, .field-groups' ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} );
}
