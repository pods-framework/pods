import type { Page } from '@playwright/test';
import type { FieldDefinition, JourneyState } from './journey-state';
import { openPodEditById } from './pods-wizard';

function formUiSelectors( fieldName: string ): string {
	const dashed = fieldName.replace( /_/g, '-' );
	return [
		`#pods-form-ui-${ fieldName }`,
		`#pods-form-ui-${ dashed }`,
		`[name="${ fieldName }"]`,
		`select[name="${ fieldName }"]`,
		`textarea[name="${ fieldName }"]`,
		`input[name="${ fieldName }"]`,
	].join( ', ' );
}

async function selectFieldOption( page: Page, fieldName: string, value: string ): Promise<void> {
	const modal = page.locator( '.pods-settings-modal' );

	/*
	 * Relationship format options (Selection Type / Input Type) render as radios.
	 */
	const radio = modal.locator(
		`input[type="radio"][name="${ fieldName }"][value="${ value }"]`,
	).first();
	if ( await radio.count() ) {
		await radio.scrollIntoViewIfNeeded().catch( () => undefined );
		const id = await radio.getAttribute( 'id' );
		if ( id ) {
			const label = modal.locator( `label[for="${ id }"]` ).first();
			if ( await label.count() ) {
				await label.click( { force: true } );
				return;
			}
		}
		await radio.check( { force: true } ).catch( async () => {
			await radio.click( { force: true } );
		} );
		return;
	}

	const select = modal.locator( formUiSelectors( fieldName ) ).locator( 'visible=true' ).first()
		.or( modal.locator( `select[name="${ fieldName }"]` ).first() );
	if ( await modal.locator( `select[name="${ fieldName }"], #pods-form-ui-${ fieldName }, #pods-form-ui-${ fieldName.replace( /_/g, '-' ) }` ).count() ) {
		const nativeSelect = modal.locator(
			`select[name="${ fieldName }"], #pods-form-ui-${ fieldName }, #pods-form-ui-${ fieldName.replace( /_/g, '-' ) }`,
		).first();
		await nativeSelect.scrollIntoViewIfNeeded().catch( () => undefined );
		await nativeSelect.waitFor( { state: 'visible', timeout: 30_000 } );
		await nativeSelect.selectOption( value );
		return;
	}

	throw new Error( `Unable to set field option ${ fieldName }=${ value }` );
}

async function fillFieldInput( page: Page, fieldName: string, value: string ): Promise<void> {
	const modal = page.locator( '.pods-settings-modal' );
	const input = modal.locator( formUiSelectors( fieldName ) ).first();
	await input.waitFor( { state: 'visible', timeout: 30_000 } );
	await input.fill( value );
}

async function ensureCheckbox( page: Page, fieldName: string, shouldCheck: boolean ): Promise<void> {
	const modal = page.locator( '.pods-settings-modal' );
	const checkbox = modal.locator(
		`#pods-form-ui-${ fieldName.replace( /_/g, '-' ) }, input[name="${ fieldName }"][type="checkbox"]`,
	).first();
	if ( ! await checkbox.count() ) {
		return;
	}

	const isChecked = await checkbox.isChecked().catch( () => false );
	if ( isChecked === shouldCheck ) {
		return;
	}

	const id = await checkbox.getAttribute( 'id' );
	if ( id ) {
		const label = modal.locator( `label[for="${ id }"]` ).first();
		if ( await label.count() ) {
			await label.click( { force: true } );
			return;
		}
	}

	await checkbox.click( { force: true } );
}

async function openFieldModalTab( page: Page, name: RegExp ): Promise<void> {
	const modal = page.locator( '.pods-settings-modal' );
	const tab = modal.locator( '.pods-settings-modal__tab-item, button, a' ).filter( { hasText: name } ).first();
	if ( await tab.isVisible().catch( () => false ) ) {
		await tab.click().catch( () => undefined );
		await page.waitForTimeout( 300 );
	}
}

async function applyFieldExtras( page: Page, field: FieldDefinition ): Promise<void> {
	if ( ! field.extra ) {
		return;
	}

	const extra = field.extra;

	if ( field.type === 'pick' && extra.pick_object ) {
		await page.waitForTimeout( 500 );
		await selectFieldOption( page, 'pick_object', extra.pick_object );

		if ( extra.pick_custom ) {
			await page.waitForTimeout( 300 );
			await fillFieldInput( page, 'pick_custom', extra.pick_custom );
		}

		await openFieldModalTab( page, /^Relationship Options$/i );

		if ( extra.pick_format_type ) {
			await page.waitForTimeout( 300 );
			await selectFieldOption( page, 'pick_format_type', extra.pick_format_type );
		}

		if ( extra.pick_format_single ) {
			await page.waitForTimeout( 300 );
			await selectFieldOption( page, 'pick_format_single', extra.pick_format_single );
		}

		if ( extra.pick_format_multi ) {
			await page.waitForTimeout( 300 );
			await selectFieldOption( page, 'pick_format_multi', extra.pick_format_multi );
		}
	}

	if ( field.type === 'paragraph' && extra.paragraph_allow_html === '1' ) {
		await openFieldModalTab( page, /Additional|Options|HTML/i );
		await ensureCheckbox( page, 'paragraph_allow_html', true );
	}

	if ( field.type === 'wysiwyg' && extra.wysiwyg_editor ) {
		await openFieldModalTab( page, /Additional|Options|Editor/i );
		const editorSelect = page.locator( '.pods-settings-modal' ).locator(
			'#pods-form-ui-wysiwyg-editor, select[name="wysiwyg_editor"]',
		).first();
		if ( await editorSelect.count() ) {
			await editorSelect.selectOption( extra.wysiwyg_editor ).catch( () => undefined );
		}
	}

	if ( field.type === 'file' && extra.file_uploader ) {
		await openFieldModalTab( page, /Additional|Options|File|Upload/i );
		const uploader = page.locator( '.pods-settings-modal' ).locator(
			'#pods-form-ui-file-uploader, select[name="file_uploader"]',
		).first();
		if ( await uploader.count() ) {
			await uploader.selectOption( extra.file_uploader ).catch( () => undefined );
		}
	}

	if ( field.type === 'boolean' && extra.boolean_format_type ) {
		await openFieldModalTab( page, /Additional|Options|Format/i );
		const format = page.locator( '.pods-settings-modal' ).locator(
			'#pods-form-ui-boolean-format-type, select[name="boolean_format_type"]',
		).first();
		if ( await format.count() ) {
			await format.selectOption( extra.boolean_format_type ).catch( () => undefined );
		}
	}

	if ( extra.html5 === '1' && field.type === 'datetime' ) {
		await openFieldModalTab( page, /Additional|Input|HTML5/i );
		const html5Name = `${ field.type }_html5`;
		const checkbox = page.locator( '.pods-settings-modal' ).locator(
			`#pods-form-ui-${ html5Name.replace( /_/g, '-' ) }, input[name="${ html5Name }"]`,
		).first();
		if ( await checkbox.count() ) {
			await ensureCheckbox( page, html5Name, true );
		} else {
			const anyHtml5 = page.locator( '.pods-settings-modal input[type="checkbox"][name*="html5"]' ).first();
			if ( await anyHtml5.count() ) {
				const checked = await anyHtml5.isChecked().catch( () => false );
				if ( ! checked ) {
					await anyHtml5.click( { force: true } );
				}
			}
		}
	}
}

async function addField( page: Page, field: FieldDefinition ): Promise<void> {
	await page.locator( '.pods-field-group_add_field_link' ).first().click();
	const modal = page.locator( '.pods-settings-modal' );
	await modal.waitFor( { state: 'visible', timeout: 30_000 } );

	await fillFieldInput( page, 'label', field.label );

	const nameInput = modal.locator( '#pods-form-ui-name, input[name="name"]' ).first();
	if ( await nameInput.isVisible().catch( () => false ) ) {
		await nameInput.fill( field.name );
	}

	await selectFieldOption( page, 'type', field.type );
	await applyFieldExtras( page, field );

	const saveButton = modal.getByRole( 'button', { name: /Save New Field/i } );
	await saveButton.click();
	await modal.waitFor( { state: 'hidden', timeout: 60_000 } );
	await page.locator( `.pods-field_name:has-text("${ field.name }")` ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} );
}

export async function savePod( page: Page ): Promise<void> {
	const saveButton = page.locator( '#publishing-action .button-primary, #publish' ).first();
	await saveButton.click();
	await page.locator( '.notice-success, #message.updated, .pods-admin .updated' ).first().waitFor( {
		state: 'visible',
		timeout: 60_000,
	} ).catch( async () => {
		/*
		 * Some Pods builds show a transient "Saved" state on the button instead of a notice.
		 */
		await page.waitForTimeout( 2000 );
	} );
}

export async function ensurePodIsPublic( page: Page ): Promise<void> {
	/*
	 * public / publicly_queryable live under Access Rights (not Labels).
	 */
	const accessTab = page.locator( '.pods-nav-tabs .pods-nav-tab-link' ).filter( {
		hasText: /^Access Rights$/i,
	} ).first();
	if ( await accessTab.count() ) {
		await accessTab.click();
	} else {
		const fallback = page.locator( '.pods-nav-tabs .pods-nav-tab-link' ).filter( {
			hasText: /Advanced Options/i,
		} ).first();
		if ( await fallback.count() ) {
			await fallback.click();
		}
	}

	for ( const name of [ 'public', 'publicly_queryable' ] ) {
		const checkbox = page.locator( `#pods-form-ui-${ name.replace( /_/g, '-' ) }, input[name="${ name }"]` ).first();
		if ( ! await checkbox.count() ) {
			continue;
		}
		const isChecked = await checkbox.isChecked().catch( () => false );
		if ( isChecked ) {
			continue;
		}
		const id = await checkbox.getAttribute( 'id' );
		if ( id ) {
			const label = page.locator( `label[for="${ id }"]` ).first();
			if ( await label.count() ) {
				await label.click( { force: true } );
				continue;
			}
		}
		await checkbox.evaluate( ( el ) => {
			( el as HTMLInputElement ).click();
		} );
	}
}

async function openManageFieldsTab( page: Page ): Promise<void> {
	const fieldsTab = page.locator( '.pods-nav-tabs .pods-nav-tab-link, .pods-nav-tab-link' ).filter( {
		hasText: /^Fields$/i,
	} ).first();
	if ( await fieldsTab.count() ) {
		await fieldsTab.click();
	}
	await page.locator( '.pods-field-group_add_field_link, .pods-field-list' ).first().waitFor( {
		state: 'visible',
		timeout: 30_000,
	} );
}

export async function addAllCptFields( page: Page, state: JourneyState ): Promise<void> {
	if ( ! state.cptPodId ) {
		throw new Error( 'CPT pod id is required before adding fields' );
	}

	await openPodEditById( page, state.cptPodId );
	await ensurePodIsPublic( page );
	await openManageFieldsTab( page );

	for ( const field of state.fields ) {
		await addField( page, field );
	}

	await ensurePodIsPublic( page );
	await savePod( page );
	await openManageFieldsTab( page );
}
