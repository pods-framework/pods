import { test, expect } from '@playwright/test';
import { assertFrontendBlocks, createBlocksPage } from '../helpers/blocks';
import { hygieneCleanup, teardownJourney } from '../helpers/cleanup';
import { addAllCptFields } from '../helpers/edit-pod-fields';
import { createJourneyState } from '../helpers/journey-state';
import { detectActivePodsVersion, supportsRelatedItemListBlock } from '../helpers/pods-version';
import { getLocalConfig } from '../helpers/config';
import {
	assertEditorTitle,
	createCptPost,
	fillCptPostFields,
	reloadAndAssertCptFields,
} from '../helpers/post-editor';
import { ensureDynamicFeaturesForE2E } from '../helpers/pods-settings';
import { createCustomPostTypePod, extendPostPod } from '../helpers/pods-wizard';

test.describe.configure( { mode: 'serial' } );

const state = createJourneyState();
state.relatedUserLabel = getLocalConfig().adminUser;

const userField = state.fields.find(
	( field ) => field.type === 'pick' && field.extra?.pick_object === 'user',
);
if ( userField ) {
	userField.value = state.relatedUserLabel;
}

test.describe( 'Pods admin journey', () => {
	test.beforeAll( async ( { browser } ) => {
		const page = await browser.newPage();
		state.podsVersion = await detectActivePodsVersion( page );
		state.includeRelatedItemListBlock = supportsRelatedItemListBlock( state );
		await hygieneCleanup( page );
		await ensureDynamicFeaturesForE2E( page );
		await page.close();
	} );

	test.afterAll( async ( { browser } ) => {
		const page = await browser.newPage();
		try {
			await teardownJourney( page, state );
		} finally {
			await page.close();
		}
	} );

	test( '1. creates a custom post type pod', async ( { page } ) => {
		await createCustomPostTypePod( page, state );
		expect( state.cptPodId ).toBeTruthy();
		await expect( page ).toHaveURL( /action=edit/ );
		await expect( page.locator( 'body' ) ).toContainText( state.cptSingular );
	} );

	test( '2. extends the Post post type as a pod', async ( { page } ) => {
		await extendPostPod( page, state );
		expect( state.extendedPostPodId ).toBeTruthy();
		await expect( page ).toHaveURL( /action=edit/ );
	} );

	test( '3. adds the selected field types to the CPT pod', async ( { page } ) => {
		await addAllCptFields( page, state );
		for ( const field of state.fields ) {
			await expect( page.locator( `.pods-field_name:has-text("${ field.name }")` ).first() ).toBeVisible();
		}
	} );

	test( '4. creates a new CPT post', async ( { page } ) => {
		await createCptPost( page, state );
		expect( state.cptPostId ).toBeTruthy();
		await assertEditorTitle( page, state.cptPostTitle );
	} );

	test( '5. fills custom fields on the CPT post', async ( { page } ) => {
		await fillCptPostFields( page, state );
	} );

	test( '6. confirms field values persist after reload', async ( { page } ) => {
		await reloadAndAssertCptFields( page, state );
	} );

	test( '7-8. creates a page with all Pods blocks', async ( { page } ) => {
		await createBlocksPage( page, state );
		expect( state.pageId ).toBeTruthy();
	} );

	test( '9. confirms frontend output for embedded Pods blocks', async ( { page } ) => {
		await assertFrontendBlocks( page, state );
	} );

	test( 'teardown deletes page, CPT post, CPT pod, and Post pod when created by this run', async ( { page } ) => {
		const createdPostPod = state.extendedPostCreatedByUs;
		await teardownJourney( page, state );

		await page.goto( '/wp-admin/admin.php?page=pods', { waitUntil: 'domcontentloaded' } );

		/*
		 * Empty Manage Pods can be:
		 * - "No Pods found" list empty state
		 * - redirect to Add New wizard when zero pods remain
		 * - a normal list table with other pods still present
		 */
		const emptyState = page.getByText( /No Pods found|You do not have any Pods set up yet/i );
		const addNewWizard = page.getByRole( 'heading', { name: /Add New Pod/i } );
		const podsTable = page.locator( 'table.wp-list-table' );
		await Promise.race( [
			emptyState.waitFor( { state: 'visible', timeout: 15_000 } ),
			addNewWizard.waitFor( { state: 'visible', timeout: 15_000 } ),
			podsTable.waitFor( { state: 'visible', timeout: 15_000 } ),
		] ).catch( () => undefined );

		if ( await emptyState.isVisible().catch( () => false ) ) {
			await expect( emptyState ).toBeVisible();
		} else if ( await addNewWizard.isVisible().catch( () => false ) ) {
			await expect( page.getByText( state.cptName, { exact: true } ) ).toHaveCount( 0 );
		} else {
			await expect( podsTable ).toBeVisible();
			await expect( podsTable ).not.toContainText( state.cptName );
			if ( createdPostPod ) {
				await expect( podsTable.locator( 'tbody tr' ).filter( { hasText: /\bpost\b/ } ) ).toHaveCount( 0 );
			}
		}
	} );
} );
