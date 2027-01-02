import type { Page } from '@playwright/test';

/**
 * Ensure Pods dynamic features needed by the journey are enabled.
 * Defaults only include display + form; View blocks require `view`.
 */
export async function ensureDynamicFeaturesForE2E( page: Page ): Promise<void> {
	await page.goto( '/wp-admin/admin.php?page=pods-settings', { waitUntil: 'domcontentloaded' } );

	const securityTab = page.locator( 'a[href="#heading-security"], #heading-security' ).first();
	if ( await securityTab.count() ) {
		await securityTab.click().catch( () => undefined );
	}

	const allowYes = page.locator(
		'input[name="dynamic_features_allow"][value="1"], #pods-form-ui-dynamic-features-allow-1',
	).first();
	if ( await allowYes.count() ) {
		await allowYes.check( { force: true } ).catch( async () => {
			const id = await allowYes.getAttribute( 'id' );
			if ( id ) {
				await page.locator( `label[for="${ id }"]` ).first().click( { force: true } );
			} else {
				await allowYes.click( { force: true } );
			}
		} );
	}

	for ( const feature of [ 'display', 'form', 'view' ] ) {
		const box = page.locator(
			`input[type="checkbox"][name="dynamic_features_enabled[]"][value="${ feature }"], input[type="checkbox"][name="pods_settings[dynamic_features_enabled][]"][value="${ feature }"], input[type="checkbox"][value="${ feature }"]`,
		).first();
		if ( ! await box.count() ) {
			continue;
		}
		const checked = await box.isChecked().catch( () => false );
		if ( checked ) {
			continue;
		}
		await box.check( { force: true } ).catch( async () => {
			const id = await box.getAttribute( 'id' );
			if ( id ) {
				await page.locator( `label[for="${ id }"]` ).first().click( { force: true } );
			} else {
				await box.click( { force: true } );
			}
		} );
	}

	const save = page.getByRole( 'button', { name: /Save Changes|Save Settings|Save/i } )
		.or( page.locator( 'input#submit.button-primary, input[type="submit"].button-primary' ) )
		.first();
	await save.click();

	await page.locator( '.updated, .notice-success, .pods-admin .updated' ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} ).catch( () => undefined );
}
