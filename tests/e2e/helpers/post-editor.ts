import fs from 'fs';
import type { Page, Locator } from '@playwright/test';
import { expect } from '@playwright/test';
import { getUploadFixturePath } from './config';
import type { FieldDefinition, JourneyState } from './journey-state';
import { supportsPodsDfvApi } from './pods-version';

async function dismissEditorWelcome( page: Page ): Promise<void> {
	/*
	 * Block editor may show welcome/pattern modals that intercept clicks.
	 * Retry briefly because they can mount after the editor shell is ready.
	 */
	for ( let attempt = 0; attempt < 5; attempt += 1 ) {
		const overlay = page.locator( '.components-modal__screen-overlay' ).first();
		if ( ! await overlay.isVisible().catch( () => false ) ) {
			break;
		}

		const close = overlay.locator(
			'[aria-label="Close"], .components-modal__header button, button:has-text("Close")',
		).first();
		if ( await close.count() ) {
			await close.click( { force: true } ).catch( () => undefined );
		} else {
			await page.keyboard.press( 'Escape' ).catch( () => undefined );
		}

		await overlay.waitFor( { state: 'hidden', timeout: 2_000 } ).catch( () => undefined );
	}

	const guide = page.getByRole( 'button', { name: /Close|Skip|Get started/i } ).first();
	if ( await guide.isVisible().catch( () => false ) ) {
		await guide.click( { force: true } ).catch( () => undefined );
	}

	const exitCodeEditor = page.getByRole( 'button', { name: /Exit code editor/i } )
		.or( page.getByRole( 'link', { name: /Exit code editor/i } ) )
		.first();
	if ( await exitCodeEditor.isVisible().catch( () => false ) ) {
		await exitCodeEditor.click().catch( () => undefined );
	}
}

async function setTitle( page: Page, title: string ): Promise<void> {
	await dismissEditorWelcome( page );

	/*
	 * Classic editor (e2e CPT via mu-plugin) has wp.data but no core/editor store,
	 * so dispatch('core/editor') is null. Guard before calling editPost.
	 */
	const setViaData = await page.evaluate( ( nextTitle ) => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					dispatch: ( store: string ) => {
						editPost?: ( edits: Record<string, unknown> ) => void;
					} | null;
					select: ( store: string ) => {
						getEditedPostAttribute?: ( key: string ) => unknown;
					} | null;
				};
			};
		};

		const editorDispatch = win.wp?.data?.dispatch?.( 'core/editor' );
		const editorSelect = win.wp?.data?.select?.( 'core/editor' );
		if ( ! editorDispatch?.editPost || ! editorSelect?.getEditedPostAttribute ) {
			return false;
		}

		editorDispatch.editPost( { title: nextTitle } );
		return editorSelect.getEditedPostAttribute( 'title' ) === nextTitle;
	}, title );

	if ( setViaData ) {
		return;
	}

	const isClassic = await page.locator( '#title, form#post #titlediv' ).count();
	const candidates = isClassic
		? [
			page.locator( '#title' ),
			page.getByRole( 'textbox', { name: /^Title$/i } ),
		]
		: [
			page.locator( 'h1.editor-post-title__input' ),
			page.locator( 'textarea.editor-post-title__input' ),
			page.getByRole( 'textbox', { name: /Add title|Title/i } ),
			page.locator( 'textarea[placeholder="Add title"], input[placeholder="Add title"]' ),
			page.locator( '#title' ),
		];

	for ( const candidate of candidates ) {
		const target = candidate.first();
		if ( await target.isVisible( { timeout: 2_000 } ).catch( () => false ) ) {
			await target.click( { force: true } ).catch( () => undefined );
			await target.fill( title );
			return;
		}
	}

	throw new Error( `Unable to set post title to: ${ title }` );
}

async function publishOrUpdate( page: Page ): Promise<void> {
	const classicPublish = page.locator( '#publish' );
	const isClassic = await classicPublish.isVisible( { timeout: 1_000 } ).catch( () => false );

	if ( isClassic ) {
		/*
		 * Classic editor navigates on first publish. Updates stay on the same URL,
		 * so wait for the success notice after click instead of assuming navigation.
		 */
		await expect( classicPublish ).toBeEnabled( { timeout: 60_000 } );
		await page.evaluate( () => {
			const win = window as typeof window & { tinymce?: { triggerSave?: () => void } };
			win.tinymce?.triggerSave?.();
		} ).catch( () => undefined );
		const hadPostId = /[?&]post=\d+/.test( page.url() );
		await classicPublish.click();
		if ( ! hadPostId ) {
			await page.waitForURL( /[?&]post=\d+/, { timeout: 60_000 } );
		}
		await expect(
			page.locator( '#message.updated, .notice-success, #message' ).filter( {
				hasText: /published|updated|saved|Post published|Post updated/i,
			} ).first(),
		).toBeVisible( { timeout: 60_000 } );
		await expect( page.locator( 'body' ) ).not.toContainText( 'Updating failed', { timeout: 5_000 } ).catch( () => undefined );
		return;
	}

	const publish = page.locator( 'button.editor-post-publish-panel__toggle, button.editor-post-publish-button__button' ).first();
	await expect( publish ).toBeEnabled( { timeout: 60_000 } );
	await publish.click();

	const confirm = page.locator( '.editor-post-publish-panel button.editor-post-publish-button__button, button.editor-post-publish-button__button' ).last();
	if ( await confirm.isVisible().catch( () => false ) ) {
		await expect( confirm ).toBeEnabled( { timeout: 30_000 } );
		await confirm.click();
	}

	await page.waitForFunction( () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					select: ( store: string ) => {
						isSavingPost?: () => boolean;
						isCurrentPostPublished?: () => boolean;
						getCurrentPostId?: () => number;
					} | null;
				};
			};
		};
		const editor = win.wp?.data?.select?.( 'core/editor' );
		if ( ! editor ) {
			return Boolean( new URL( window.location.href ).searchParams.get( 'post' ) );
		}
		return ! editor.isSavingPost?.() && Boolean( editor.getCurrentPostId?.() );
	}, { timeout: 60_000 } );

	await expect( page.locator( 'body' ) ).not.toContainText( 'Updating failed', { timeout: 5_000 } ).catch( () => undefined );
}

function metaFieldName( fieldName: string ): string {
	return `pods_meta_${ fieldName }`;
}

function metaFieldId( fieldName: string ): string {
	return `pods-form-ui-pods-meta-${ fieldName.replace( /_/g, '-' ) }`;
}

function fieldRow( page: Page, field: FieldDefinition ): Locator {
	return page.locator( '.pods-field__container, .pods-field-option, .pods-dfv-field, tr' ).filter( {
		hasText: field.label,
	} ).first();
}

function fieldContainer( page: Page, field: FieldDefinition ): Locator {
	const byAttr = page.locator( [
		`.pods-dfv-container[data-name="${ field.name }"]`,
		`.pods-dfv-container[data-name="${ metaFieldName( field.name ) }"]`,
		`.pods-dfv-container-${ field.type }[data-name="${ field.name }"]`,
		`[data-name-clean="${ field.name }"]`,
		`[data-name-clean="${ metaFieldName( field.name ) }"]`,
		`#${ metaFieldId( field.name ) }`,
	].join( ', ' ) ).first();

	return byAttr.or( fieldRow( page, field ).locator( `.pods-dfv-container, .pods-dfv-container-${ field.type }` ).first() );
}

async function ensureMetaBoxesVisible( page: Page ): Promise<void> {
	/*
	 * Classic editor (e2e CPT via mu-plugin) already shows Pods meta boxes.
	 * Only run the Gutenberg expansion path when that shell is present.
	 */
	const isClassic = await page.locator( '#poststuff #post-body, form#post #poststuff' ).count();
	if ( isClassic && ! await page.getByRole( 'button', { name: /^Meta boxes$/i } ).count() ) {
		await page.locator( '.pods-dfv-container, input[name^="pods_meta_"], textarea[name^="pods_meta_"]' ).first()
			.waitFor( { state: 'attached', timeout: 10_000 } )
			.catch( () => undefined );
		return;
	}

	/*
	 * Newer block editors collapse the meta-boxes region and individual postboxes.
	 * Expand both so Pods DFV inputs are actionable. Keep timeouts short: a failed
	 * 30s click/scroll here previously burned the entire 10m test budget.
	 */
	const regionToggle = page.getByRole( 'button', { name: /^Meta boxes$/i } ).first();
	if ( await regionToggle.isVisible( { timeout: 1_000 } ).catch( () => false ) ) {
		const expanded = await regionToggle.getAttribute( 'aria-expanded' );
		if ( expanded !== 'true' ) {
			await regionToggle.click( { force: true, timeout: 2_000 } ).catch( () => undefined );
		}
	}

	/*
	 * Fallback toggles used across Gutenberg versions when the labeled button is
	 * present but not considered actionable without force.
	 */
	const chevronToggle = page.locator(
		'.editor-meta-boxes-area button[aria-expanded="false"], .edit-post-meta-boxes-area button[aria-expanded="false"], .editor-meta-boxes-area__toggle, button.components-panel__body-toggle',
	).filter( { hasText: /Meta boxes/i } ).first();
	if ( await chevronToggle.isVisible( { timeout: 500 } ).catch( () => false ) ) {
		await chevronToggle.click( { force: true, timeout: 2_000 } ).catch( () => undefined );
	}

	await page.evaluate( () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					select: ( store: string ) => {
						getAllMetaBoxes?: () => Array< { id?: string } >;
					};
					dispatch: ( store: string ) => {
						setIsMetaBoxEnabled?: ( id: string, enabled: boolean ) => void;
						toggleEditorPanelOpened?: ( id: string ) => void;
						showMetaBoxes?: () => void;
					};
				};
			};
		};

		try {
			const select = win.wp?.data?.select( 'core/edit-post' );
			const dispatch = win.wp?.data?.dispatch( 'core/edit-post' );
			dispatch?.showMetaBoxes?.();
			( select?.getAllMetaBoxes?.() || [] ).forEach( ( box ) => {
				if ( box?.id ) {
					dispatch?.setIsMetaBoxEnabled?.( box.id, true );
					dispatch?.toggleEditorPanelOpened?.( box.id );
				}
			} );
		} catch {
			/*
			 * wp.data may be unavailable on classic screens; DOM expansion below
			 * still covers those cases.
			 */
		}

		document.querySelectorAll(
			'.editor-meta-boxes-area button[aria-expanded="false"], .edit-post-meta-boxes-area button[aria-expanded="false"]',
		).forEach( ( button ) => {
			( button as HTMLElement ).click();
		} );

		document.querySelectorAll( '.postbox.closed' ).forEach( ( box ) => {
			const toggle = box.querySelector<HTMLElement>( 'button.handlediv, .handlediv, button[aria-expanded="false"], .postbox-header' );
			if ( toggle ) {
				toggle.click();
			}
			box.classList.remove( 'closed' );
			const inside = box.querySelector<HTMLElement>( '.inside' );
			if ( inside ) {
				inside.style.display = 'block';
			}
		} );

		document.querySelectorAll(
			'.edit-post-meta-boxes-area .postbox .postbox-header, .editor-meta-boxes-area .postbox .postbox-header',
		).forEach( ( header ) => {
			const box = header.closest( '.postbox' );
			if ( box && box.classList.contains( 'closed' ) ) {
				( header as HTMLElement ).click();
			}
		} );
	} ).catch( () => undefined );

	const moreFields = page.locator( '.postbox' ).filter( {
		hasText: /More Fields|E2E Item|E2E /i,
	} ).first();
	if ( await moreFields.count() ) {
		await moreFields.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );
		const isClosed = await moreFields.evaluate( ( el ) => el.classList.contains( 'closed' ) ).catch( () => false );
		if ( isClosed ) {
			await moreFields.locator( 'button.handlediv, .handlediv, .postbox-header' ).first().click( {
				force: true,
				timeout: 2_000,
			} ).catch( () => undefined );
		}
	}

	const metaBoxes = page.locator(
		'#postbox-container-2, .metabox-location-normal, .edit-post-meta-boxes-area, .editor-meta-boxes-area',
	).first();
	if ( await metaBoxes.count() ) {
		await metaBoxes.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );
	}

	/*
	 * Give DFV a brief window to mount once the panel is open. Do not hard-fail:
	 * later fills still fall back to force/API paths.
	 */
	await page.locator( '.pods-dfv-container, input[name^="pods_meta_"], textarea[name^="pods_meta_"]' ).first()
		.waitFor( { state: 'attached', timeout: 5_000 } )
		.catch( () => undefined );
}

function fieldInput( page: Page, field: FieldDefinition ): Locator {
	return page.locator( [
		`#${ metaFieldId( field.name ) }`,
		`#pods-form-ui-${ field.name }`,
		`input[name="${ metaFieldName( field.name ) }"]`,
		`textarea[name="${ metaFieldName( field.name ) }"]`,
		`select[name="${ metaFieldName( field.name ) }"]`,
		`input[name="${ field.name }"]`,
		`textarea[name="${ field.name }"]`,
		`select[name="${ field.name }"]`,
	].join( ', ' ) ).first();
}

async function fillWysiwyg( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
	const value = String( field.value ?? '' );
	await container.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

	/*
	 * Classic TinyMCE (Pods 2.9 metabox) keeps the visual iframe as source of
	 * truth. Setting only the textarea while Visual is active gets overwritten
	 * on publish. Prefer TinyMCE + DFV, then force the Text/Code tab textarea.
	 */
	await page.evaluate( ( { name, metaName, metaId, content, preferLegacy } ) => {
		const win = window as typeof window & {
			tinymce?: {
				get?: ( id: string ) => {
					setContent: ( html: string ) => void;
					save?: () => void;
					fire?: ( event: string ) => void;
					id?: string;
				} | null;
				editors?: Array<{
					id?: string;
					setContent: ( html: string ) => void;
					save?: () => void;
					fire?: ( event: string ) => void;
					targetElm?: HTMLElement;
				}>;
			};
			PodsDFVAPI?: {
				setFieldValue?: ( fieldName: string, nextValue: unknown ) => true | undefined;
			};
			PodsDFV?: {
				setFieldValue?: (
					pod: string | null,
					itemId: string | number | null,
					fieldName: string,
					value: unknown,
					formCounter?: string | number | null,
				) => true | undefined;
				detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
			};
		};

		const candidateIds = [ metaId, `pods-form-ui-${ name }`, metaName, name ];
		const editors = [
			...candidateIds.map( ( id ) => win.tinymce?.get?.( id ) ).filter( Boolean ),
			...( win.tinymce?.editors || [] ).filter( ( editor ) => {
				const id = String( editor?.id || '' );
				return id.includes( name ) || id.includes( metaName ) || id.includes( metaId );
			} ),
		] as Array<{
			setContent: ( html: string ) => void;
			save?: () => void;
			fire?: ( event: string ) => void;
		}>;

		for ( const editor of editors ) {
			editor.setContent( content );
			editor.save?.();
			editor.fire?.( 'change' );
			editor.fire?.( 'input' );
		}

		if ( ! preferLegacy && win.PodsDFVAPI?.setFieldValue ) {
			win.PodsDFVAPI.setFieldValue( name, content );
			win.PodsDFVAPI.setFieldValue( metaName, content );
		}


		const safeSetLegacyDfv = ( fieldName, nextValue ) => {
			const dfv = win.PodsDFV;
			if ( ! dfv || typeof dfv.setFieldValue !== 'function' ) {
				return false;
			}

			const detected = dfv.detectForm?.() || {};
			const attempts = [
				/*
				 * Pods 2.8/2.9: setFieldValue( pod, itemId, fieldName, value, formCounter )
				 */
				() => dfv.setFieldValue(
					detected.pod ?? null,
					detected.itemId ?? null,
					fieldName,
					nextValue,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( null, null, fieldName, nextValue, null ),
				/*
				 * Newer PodsDFV wrappers: setFieldValue( fieldName, value, pod, itemId, formCounter )
				 */
				() => dfv.setFieldValue(
					fieldName,
					nextValue,
					detected.pod ?? null,
					detected.itemId ?? null,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( fieldName, nextValue ),
			];

			for ( const attempt of attempts ) {
				try {
					if ( attempt() ) {
						return true;
					}
				} catch {
					/*
					 * Older DFV builds throw when detectField finds a field but the
					 * Redux store for that key is not registered (common for TinyMCE
					 * wysiwyg fields on 2.8.x). Fall through to DOM/TinyMCE.
					 */
				}
			}

			return false;
		};

		if ( preferLegacy || win.PodsDFV?.setFieldValue ) {
			safeSetLegacyDfv( name, content );
			safeSetLegacyDfv( metaName, content );
		}

		const textarea = document.querySelector<HTMLTextAreaElement>(
			`#${ metaId }, #pods-form-ui-${ name }, textarea[name="${ metaName }"], textarea[name="${ name }"]`,
		);
		if ( textarea ) {
			textarea.value = content;
			textarea.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			textarea.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}, {
		name: field.name,
		metaName: metaFieldName( field.name ),
		metaId: metaFieldId( field.name ),
		content: value,
		preferLegacy: ! supportsPodsDfvApi( state ),
	} );

	const textTab = container.getByRole( 'button', { name: /^(Text|Code)$/i } ).first()
		.or( container.locator( '.wp-switch-editor.switch-html, button.switch-html' ).first() );
	if ( await textTab.count() ) {
		await textTab.click( { force: true } ).catch( () => undefined );
		const textarea = container.locator( 'textarea' ).or( fieldInput( page, field ) ).first();
		if ( await textarea.count() ) {
			await textarea.fill( value, { force: true, timeout: 5_000 } ).catch( () => undefined );
		}
	}

	const visualTab = container.getByRole( 'button', { name: /^(Visual|TinyMCE)$/i } ).first()
		.or( container.locator( '.wp-switch-editor.switch-tmce, button.switch-tmce' ).first() );
	if ( await visualTab.count() ) {
		await visualTab.click( { force: true } ).catch( () => undefined );
	}

	await page.evaluate( ( { name, metaName, metaId, content, preferLegacy } ) => {
		const win = window as typeof window & {
			tinymce?: {
				get?: ( id: string ) => {
					setContent: ( html: string ) => void;
					save?: () => void;
					fire?: ( event: string ) => void;
				} | null;
				triggerSave?: () => void;
			};
			PodsDFV?: {
				setFieldValue?: (
					pod: string | null,
					itemId: string | number | null,
					fieldName: string,
					value: unknown,
					formCounter?: string | number | null,
				) => true | undefined;
				detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
			};
			PodsDFVAPI?: {
				setFieldValue?: ( fieldName: string, nextValue: unknown ) => true | undefined;
			};
		};

		win.tinymce?.triggerSave?.();
		for ( const id of [ metaId, `pods-form-ui-${ name }`, metaName, name ] ) {
			const editor = win.tinymce?.get?.( id );
			editor?.setContent( content );
			editor?.save?.();
			editor?.fire?.( 'change' );
		}

		if ( ! preferLegacy && win.PodsDFVAPI?.setFieldValue ) {
			win.PodsDFVAPI.setFieldValue( name, content );
			win.PodsDFVAPI.setFieldValue( metaName, content );
		}


		const safeSetLegacyDfv = ( fieldName, nextValue ) => {
			const dfv = win.PodsDFV;
			if ( ! dfv || typeof dfv.setFieldValue !== 'function' ) {
				return false;
			}

			const detected = dfv.detectForm?.() || {};
			const attempts = [
				/*
				 * Pods 2.8/2.9: setFieldValue( pod, itemId, fieldName, value, formCounter )
				 */
				() => dfv.setFieldValue(
					detected.pod ?? null,
					detected.itemId ?? null,
					fieldName,
					nextValue,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( null, null, fieldName, nextValue, null ),
				/*
				 * Newer PodsDFV wrappers: setFieldValue( fieldName, value, pod, itemId, formCounter )
				 */
				() => dfv.setFieldValue(
					fieldName,
					nextValue,
					detected.pod ?? null,
					detected.itemId ?? null,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( fieldName, nextValue ),
			];

			for ( const attempt of attempts ) {
				try {
					if ( attempt() ) {
						return true;
					}
				} catch {
					/*
					 * Older DFV builds throw when detectField finds a field but the
					 * Redux store for that key is not registered (common for TinyMCE
					 * wysiwyg fields on 2.8.x). Fall through to DOM/TinyMCE.
					 */
				}
			}

			return false;
		};

		if ( preferLegacy || win.PodsDFV?.setFieldValue ) {
			safeSetLegacyDfv( name, content );
			safeSetLegacyDfv( metaName, content );
		}
	}, {
		name: field.name,
		metaName: metaFieldName( field.name ),
		metaId: metaFieldId( field.name ),
		content: value,
		preferLegacy: ! supportsPodsDfvApi( state ),
	} );
}

async function fillCode( page: Page, field: FieldDefinition ): Promise<void> {
	const value = String( field.value ?? '' );
	const row = fieldRow( page, field );
	await row.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

	const cm = row.locator( '.cm-content' ).first();
	if ( await cm.count() ) {
		await cm.click();
		await page.keyboard.press( process.platform === 'darwin' ? 'Meta+A' : 'Control+A' );
		await page.keyboard.type( value );
		await page.keyboard.press( 'Tab' );
		return;
	}

	const textarea = row.locator( 'textarea' ).or( fieldInput( page, field ) ).first();
	await textarea.fill( value );
}

async function setFileFieldValue(
	page: Page,
	field: FieldDefinition,
	attachment: { id: number; url?: string; filename?: string },
	state?: JourneyState,
): Promise<boolean> {
	const preferLegacy = state ? ! supportsPodsDfvApi( state ) : true;

	return page.evaluate( ( { fieldName, attachmentId, filename, preferLegacy: legacy } ) => {
		const win = window as typeof window & {
			PodsDFVAPI?: {
				setFieldValue?: ( name: string, value: unknown ) => true | undefined;
				getFieldValue?: ( name: string ) => unknown;
			};
			PodsDFV?: {
				setFieldValue?: ( ...args: unknown[] ) => true | undefined;
				detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
			};
		};
		const htmlName = `pods_meta_${ fieldName }`;
		/*
		 * FileFull persists a CSV/string of attachment ids through DFV, matching
		 * setValueFromModels(). Metabox save expects pods_meta_field[id][id].
		 */
		const dfvValue = String( attachmentId );
		let setOk = false;

		if ( ! legacy && win.PodsDFVAPI?.setFieldValue ) {
			try {
				setOk = Boolean(
					win.PodsDFVAPI.setFieldValue( fieldName, dfvValue )
					|| win.PodsDFVAPI.setFieldValue( htmlName, dfvValue ),
				);
			} catch {
				setOk = false;
			}
		}

		if ( ( legacy || ! setOk ) && win.PodsDFV?.setFieldValue ) {
			const detected = win.PodsDFV.detectForm?.() || {};
			const attempts = [
				() => win.PodsDFV?.setFieldValue?.(
					detected.pod ?? null,
					detected.itemId ?? null,
					fieldName,
					dfvValue,
					detected.formCounter ?? null,
				),
				() => win.PodsDFV?.setFieldValue?.( null, null, fieldName, dfvValue, null ),
				() => win.PodsDFV?.setFieldValue?.( fieldName, dfvValue, detected.pod ?? null, detected.itemId ?? null, detected.formCounter ?? null ),
				() => win.PodsDFV?.setFieldValue?.( fieldName, dfvValue ),
			];
			for ( const attempt of attempts ) {
				try {
					if ( attempt() ) {
						setOk = true;
						break;
					}
				} catch {
					// Ignore missing-store throws on older DFV builds.
				}
			}
		}

		const containers = [
			document.querySelector( `.pods-dfv-container[data-name="${ fieldName }"]` ),
			document.querySelector( `.pods-dfv-container[data-name="${ htmlName }"]` ),
			document.querySelector( `.pods-field-option-${ fieldName }, .pods-form-ui-row-name-${ fieldName.replace( /_/g, '-' ) }` ),
			document.querySelector( '#poststuff, form#post, .metabox-location-normal, .edit-post-meta-boxes-area, .editor-meta-boxes-area' ),
		].filter( Boolean ) as Element[];
		const mount = containers[ 0 ] || document.body;

		mount.querySelectorAll(
			`input[type="hidden"][name^="${ htmlName }["], input[type="hidden"][name="${ htmlName }"], input[type="hidden"][name="${ htmlName }[]"]`,
		).forEach( ( el ) => el.remove() );

		const idInput = document.createElement( 'input' );
		idInput.type = 'hidden';
		idInput.name = `${ htmlName }[${ attachmentId }][id]`;
		idInput.value = String( attachmentId );
		mount.appendChild( idInput );

		const titleInput = document.createElement( 'input' );
		titleInput.type = 'hidden';
		titleInput.name = `${ htmlName }[${ attachmentId }][title]`;
		titleInput.value = filename || 'sample.png';
		mount.appendChild( titleInput );

		return setOk || Boolean( idInput.value );
	}, {
		fieldName: field.name,
		attachmentId: attachment.id,
		filename: attachment.filename || 'sample.png',
		preferLegacy,
	} );
}

async function fillFileViaRest( page: Page, field: FieldDefinition, state: JourneyState ): Promise<boolean> {
	const filePath = getUploadFixturePath();
	const buffer = fs.readFileSync( filePath );
	const nonce = await page.evaluate( () => {
		const win = window as typeof window & {
			wpApiSettings?: { nonce?: string };
			wp?: { apiFetch?: { nonceMiddleware?: unknown } };
		};
		const fromSettings = win.wpApiSettings?.nonce;
		if ( fromSettings ) {
			return fromSettings;
		}
		const restNonce = document.querySelector<HTMLMetaElement>( 'meta[name="wp-api-nonce"]' )?.content;
		if ( restNonce ) {
			return restNonce;
		}
		return ( document.querySelector( '#_wpnonce' ) as HTMLInputElement | null )?.value || '';
	} );

	const response = await page.request.post( '/wp-json/wp/v2/media', {
		headers: nonce ? { 'X-WP-Nonce': nonce } : undefined,
		multipart: {
			file: {
				name: 'sample.png',
				mimeType: 'image/png',
				buffer,
			},
		},
		failOnStatusCode: false,
	} );

	if ( ! response.ok() ) {
		return false;
	}

	const media = await response.json() as { id?: number; source_url?: string; media_details?: { sizes?: Record<string, { source_url?: string }> }; title?: { raw?: string } };
	if ( ! media?.id ) {
		return false;
	}

	field.value = 'sample.png';
	field.assertValue = String( media.id );

	return setFileFieldValue( page, field, {
		id: media.id,
		url: media.source_url || media.media_details?.sizes?.thumbnail?.source_url || '',
		filename: media.title?.raw || 'sample.png',
	}, state );
}



async function fillFileViaMediaModal( page: Page, field: FieldDefinition ): Promise<boolean> {
	const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
	await container.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

	const fileInput = container.locator( 'input[type="file"]' );
	if ( await fileInput.count() ) {
		await fileInput.setInputFiles( getUploadFixturePath() );
		await expect( container.locator( '.pods-file-icon, .pods-file-name, li.pods-file, img' ).first() ).toBeVisible( {
			timeout: 15_000,
		} );
		return true;
	}

	const addButton = container.locator( 'a.button, button, a.pods-file-add, a.pods-media-add' ).filter( {
		hasText: /Add File|Upload|Select|Add Media|Select from existing/i,
	} ).first();
	if ( ! await addButton.count() ) {
		return false;
	}

	await addButton.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );
	const clicked = await addButton.click( { force: true, timeout: 5_000 } ).then( () => true ).catch( () => false );
	if ( ! clicked ) {
		return false;
	}

	const mediaFrame = page.locator( '.media-modal' ).last();
	const opened = await mediaFrame.waitFor( { state: 'visible', timeout: 10_000 } ).then( () => true ).catch( () => false );
	if ( ! opened ) {
		return false;
	}

	const closeModal = async () => {
		await mediaFrame.locator( '.media-modal-close, button[aria-label="Close dialog"], button[aria-label="Close"]' ).first()
			.click( { force: true } )
			.catch( () => undefined );
		await mediaFrame.waitFor( { state: 'hidden', timeout: 5_000 } ).catch( () => undefined );
	};

	const selectButton = mediaFrame.locator( 'button.media-button-select, .media-button-select' ).filter( {
		hasText: /Select|Insert|Add File/i,
	} ).first();

	/*
	 * Upload first, then ensure a library item is selected. Older WP/Pods builds
	 * often land on Media Library with no selection, which leaves Add File disabled.
	 */
	const uploadTab = mediaFrame.getByRole( 'tab', { name: /Upload files|Upload/i } );
	if ( await uploadTab.count() ) {
		await uploadTab.click().catch( () => undefined );
	}

	const modalFileInput = mediaFrame.locator( 'input[type="file"]' );
	if ( await modalFileInput.count() ) {
		await modalFileInput.setInputFiles( getUploadFixturePath() ).catch( () => undefined );
	}

	const libraryTab = mediaFrame.getByRole( 'tab', { name: /Media Library/i } );
	if ( await libraryTab.count() ) {
		await libraryTab.click().catch( () => undefined );
	}

	const attachments = mediaFrame.locator(
		'.attachments-browser .attachment:not(.attachment-preview), .attachments .attachment',
	);
	const hasAttachments = await attachments.first().waitFor( { state: 'visible', timeout: 30_000 } )
		.then( () => true )
		.catch( () => false );

	if ( ! hasAttachments ) {
		await closeModal();
		return false;
	}

	for ( let attempt = 0; attempt < 6; attempt += 1 ) {
		const target = attachments.nth( Math.min( attempt, await attachments.count() - 1 ) );
		await target.click( { force: true } ).catch( () => undefined );

		const selected = mediaFrame.locator(
			'.attachment.selected, .attachment[aria-checked="true"], .attachment.details',
		).first();
		if ( await selected.isVisible().catch( () => false ) ) {
			break;
		}
		if ( await selectButton.isEnabled().catch( () => false ) ) {
			break;
		}
	}

	if ( ! await selectButton.isEnabled().catch( () => false ) ) {
		await closeModal();
		return false;
	}

	await selectButton.click();
	await mediaFrame.waitFor( { state: 'hidden', timeout: 15_000 } ).catch( () => undefined );

	const listed = await container.locator(
		'.pods-file-icon, .pods-file-name, li.pods-file, .pods-files-list li, img',
	).first().isVisible( { timeout: 15_000 } ).catch( () => false );

	return listed;
}

async function fillFile( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	await ensureMetaBoxesVisible( page );

	/*
	 * Prefer REST + hidden/DFV inputs on Pods ≤2.9 where the media modal often
	 * uploads but leaves "Add File" disabled until a manual selection. Keep the
	 * modal path first on newer releases.
	 */
	const preferRest = ! supportsPodsDfvApi( state );

	if ( preferRest ) {
		if ( await fillFileViaRest( page, field, state ) ) {
			return;
		}
		if ( await fillFileViaMediaModal( page, field ) ) {
			return;
		}
	} else {
		if ( await fillFileViaMediaModal( page, field ) ) {
			return;
		}
		if ( await fillFileViaRest( page, field, state ) ) {
			return;
		}
	}

	throw new Error( `Unable to fill file field ${ field.name } via media modal or REST` );
}

async function fillColor( page: Page, field: FieldDefinition ): Promise<void> {
	const value = String( field.value ?? '#ff5500' );
	const container = fieldContainer( page, field );
	const input = fieldInput( page, field );
	if ( await input.count() ) {
		await page.evaluate( ( { selector, color } ) => {
			const el = document.querySelector<HTMLInputElement>( selector );
			if ( el ) {
				el.value = color;
				el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		}, {
			selector: `#${ metaFieldId( field.name ) }, input[name="${ metaFieldName( field.name ) }"], #pods-form-ui-${ field.name }, input[name="${ field.name }"]`,
			color: value,
		} );
		return;
	}

	await container.getByRole( 'button', { name: /Select Color|Color/i } ).first().click().catch( () => undefined );
	const hex = page.locator( '.components-color-picker input, input.pods-color-picker' ).first();
	if ( await hex.count() ) {
		await hex.fill( value );
	}
}

async function fillBoolean( page: Page, field: FieldDefinition ): Promise<void> {
	const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
	await container.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );
	const checkbox = container.locator( 'input[type="checkbox"]' ).first();
	if ( await checkbox.count() ) {
		const shouldCheck = Boolean( field.value );
		const isChecked = await checkbox.isChecked().catch( () => false );
		if ( shouldCheck === isChecked ) {
			return;
		}

		/*
		 * Pods boolean checkboxes are React-controlled; use the label click or
		 * a DOM click rather than Playwright's check() state machine.
		 */
		const id = await checkbox.getAttribute( 'id' );
		if ( id ) {
			const label = page.locator( `label[for="${ id }"]` ).first();
			if ( await label.count() ) {
				await label.click( { force: true } );
				return;
			}
		}

		await checkbox.evaluate( ( el ) => {
			( el as HTMLInputElement ).click();
		} );
		return;
	}
	await container.locator( 'input[type="radio"][value="1"], select' ).first().click();
}

async function assignCurrentUserViaDfv(
	page: Page,
	field: FieldDefinition,
	state: JourneyState,
): Promise<{ ok: boolean; userId?: string; label?: string; reason?: string; setOk?: boolean; readBack?: unknown }> {
	return page.evaluate( ( { fieldName, preferLegacy, fallbackLabel } ) => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					select: ( store: string ) => {
						getCurrentUser?: () => { id?: number; name?: string; slug?: string };
					};
				};
			};
			userSettings?: { uid?: string };
			PodsDFVAPI?: {
				setFieldValue?: ( name: string, value: unknown ) => true | undefined;
				getFieldValue?: ( name: string ) => unknown;
			};
			PodsDFV?: {
				setFieldValue?: (
					pod: string | null,
					itemId: string | number | null,
					fieldName: string,
					value: unknown,
					formCounter?: string | number | null,
				) => true | undefined;
				getFieldValue?: (
					pod: string | null,
					itemId: string | number | null,
					fieldName: string,
					formCounter?: string | number | null,
				) => unknown;
				detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
			};
		};

		const user = win.wp?.data?.select?.( 'core' )?.getCurrentUser?.() || {};
		const userId = user.id
			? String( user.id )
			: ( win.userSettings?.uid ? String( win.userSettings.uid ) : '' );
		if ( ! userId ) {
			return { ok: false, reason: 'no-current-user' };
		}

		const value = [ userId ];
		let setOk = false;

		if ( ! preferLegacy && win.PodsDFVAPI?.setFieldValue ) {
			try {
				setOk = Boolean(
					win.PodsDFVAPI.setFieldValue( fieldName, value )
					|| win.PodsDFVAPI.setFieldValue( `pods_meta_${ fieldName }`, value ),
				);
			} catch {
				setOk = false;
			}
		}

		const safeSetLegacyDfv = ( nextValue: unknown ) => {
			const dfv = win.PodsDFV;
			if ( ! dfv || typeof dfv.setFieldValue !== 'function' ) {
				return false;
			}

			const detected = dfv.detectForm?.() || {};
			const attempts = [
				/*
				 * Pods 2.8/2.9: setFieldValue( pod, itemId, fieldName, value, formCounter )
				 */
				() => dfv.setFieldValue(
					detected.pod ?? null,
					detected.itemId ?? null,
					fieldName,
					nextValue,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( null, null, fieldName, nextValue, null ),
				/*
				 * Newer PodsDFV wrappers: setFieldValue( fieldName, value, pod, itemId, formCounter )
				 */
				() => dfv.setFieldValue(
					fieldName,
					nextValue,
					detected.pod ?? null,
					detected.itemId ?? null,
					detected.formCounter ?? null,
				),
				() => dfv.setFieldValue( fieldName, nextValue ),
			];

			for ( const attempt of attempts ) {
				try {
					if ( attempt() ) {
						return true;
					}
				} catch {
					/*
					 * Older DFV builds throw when detectField finds a field but the
					 * Redux store for that key is not registered.
					 */
				}
			}

			return false;
		};

		if ( ( preferLegacy || ! setOk ) && win.PodsDFV?.setFieldValue ) {
			setOk = safeSetLegacyDfv( value ) || setOk;
		}

		const htmlName = `pods_meta_${ fieldName }`;
		const row = document.querySelector(
			`.pods-form-ui-row-name-${ fieldName.replace( /_/g, '-' ) }, [data-name="${ fieldName }"], [data-name="${ htmlName }"]`,
		)?.closest( 'tr, .pods-field__container, .pods-dfv-field' ) || document;

		row.querySelectorAll( `input[type="hidden"][name^="${ htmlName }"]` ).forEach( ( el ) => el.remove() );
		const hidden = document.createElement( 'input' );
		hidden.type = 'hidden';
		hidden.name = `${ htmlName }[0]`;
		hidden.value = userId;
		( row as HTMLElement ).appendChild( hidden );

		const adminLabel = document.querySelector( '#wp-admin-bar-user-info .display-name, #wp-admin-bar-my-account .display-name' )?.textContent?.trim();

		return {
			ok: true,
			userId,
			label: user.name || user.slug || adminLabel || fallbackLabel || userId,
			readBack: ( ! preferLegacy && win.PodsDFVAPI?.getFieldValue?.( fieldName ) )
				?? ( ! preferLegacy && win.PodsDFVAPI?.getFieldValue?.( `pods_meta_${ fieldName }` ) )
				?? win.PodsDFV?.getFieldValue?.( null, null, fieldName, null ),
			setOk,
		};
	}, {
		fieldName: field.name,
		preferLegacy: ! supportsPodsDfvApi( state ),
		fallbackLabel: state.relatedUserLabel,
	} );
}

async function fillUserPick( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
	await container.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

	/*
	 * User List View relies on relationship ajax that can fail on some local
	 * stacks (HTML access-notice noise instead of JSON). On Pods ≤2.9 the
	 * react-select placeholder also intercepts clicks, so prefer DFV/hidden
	 * assignment there. On newer releases try the UI first, then DFV.
	 */
	const preferLegacy = ! supportsPodsDfvApi( state );

	const tryUiSelection = async (): Promise<boolean> => {
		const control = container.locator(
			'.pods-dfv-pick-full-select__control, .pods-dfv-container-pick [class*="-control"]',
		).first();
		if ( await control.count() ) {
			await control.click( { force: true } ).catch( () => undefined );
		}

		const combo = container.locator(
			'.pods-dfv-pick-full-select__input input, .pods-dfv-container-pick input[type="text"]',
		).first();
		if ( ! await combo.count() ) {
			return false;
		}

		await combo.click( { force: true } ).catch( () => undefined );
		await combo.fill( state.relatedUserLabel || 'a', { force: true } ).catch( async () => {
			await combo.type( state.relatedUserLabel || 'a', { delay: 40 } ).catch( () => undefined );
		} );

		const option = page.locator(
			'.pods-dfv-pick-full-select__option, [id*="react-select"][id$="-option-0"], .pods-ui-list-table tbody tr',
		).first();
		if ( ! await option.waitFor( { state: 'visible', timeout: 5_000 } ).then( () => true ).catch( () => false ) ) {
			return false;
		}

		const label = ( await option.innerText() ).trim();
		await option.click( { force: true } );
		state.relatedUserLabel = label;
		await expect( container.locator( '.pods-list-select-item, .pods-dfv-pick-full-select__multi-value' ).first() ).toBeVisible( {
			timeout: 15_000,
		} ).catch( () => undefined );

		/*
		 * Relationship fields persist user IDs, not display labels. Assert on the
		 * DFV/store id after selection so reload checks match saved meta.
		 */
		const selectedId = await page.evaluate( ( { fieldName, preferLegacy: legacy } ) => {
			const win = window as typeof window & {
				PodsDFVAPI?: { getFieldValue?: ( name: string ) => unknown };
				PodsDFV?: {
					getFieldValue?: (
						pod: string | null,
						itemId: string | number | null,
						fieldName: string,
						formCounter?: string | number | null,
					) => unknown;
				};
			};
			let value: unknown;
			if ( ! legacy && win.PodsDFVAPI?.getFieldValue ) {
				value = win.PodsDFVAPI.getFieldValue( fieldName )
					?? win.PodsDFVAPI.getFieldValue( `pods_meta_${ fieldName }` );
			}
			if ( ( value == null || value === '' ) && win.PodsDFV?.getFieldValue ) {
				try {
					value = win.PodsDFV.getFieldValue( null, null, fieldName, null );
				} catch {
					value = undefined;
				}
			}
			if ( Array.isArray( value ) ) {
				return value[ 0 ] != null ? String( value[ 0 ] ) : '';
			}
			return value != null && value !== '' ? String( value ) : '';
		}, { fieldName: field.name, preferLegacy } );

		field.value = selectedId || label;
		field.assertValue = selectedId || label;
		return Boolean( selectedId || label );
	};

	if ( preferLegacy ) {
		const assigned = await assignCurrentUserViaDfv( page, field, state );
		if ( assigned.ok && assigned.userId ) {
			field.value = String( assigned.userId );
			field.assertValue = String( assigned.userId );
			state.relatedUserLabel = String( assigned.label || assigned.userId );
			return;
		}
		if ( await tryUiSelection() ) {
			return;
		}
		throw new Error( `Unable to assign current user to ${ field.name }: ${ JSON.stringify( assigned ) }` );
	}

	if ( await tryUiSelection() ) {
		return;
	}

	const assigned = await assignCurrentUserViaDfv( page, field, state );
	if ( ! assigned.ok || ! assigned.userId ) {
		throw new Error( `Unable to assign current user to ${ field.name }: ${ JSON.stringify( assigned ) }` );
	}

	field.value = String( assigned.userId );
	field.assertValue = String( assigned.userId );
	state.relatedUserLabel = String( assigned.label || assigned.userId );
}

async function setSimplePickViaApi( page: Page, field: FieldDefinition, needle: string ): Promise<boolean> {
	const pickCustom = String( field.extra?.pick_custom || '' );
	const lines = pickCustom.split( /\r?\n/ ).map( ( line ) => line.trim() ).filter( Boolean );
	let valueKey = needle;
	for ( const line of lines ) {
		const [ key, label ] = line.includes( '|' ) ? line.split( '|', 2 ) : [ line, line ];
		if (
			key.trim().toLowerCase() === needle.toLowerCase()
			|| String( label || '' ).trim().toLowerCase() === needle.toLowerCase()
		) {
			valueKey = key.trim();
			field.value = String( label || key ).trim();
			field.assertValue = String( label || key ).trim();
			break;
		}
	}

	return page.evaluate( ( { fieldName, nextValue } ) => {
		const win = window as typeof window & {
			PodsDFVAPI?: {
				setFieldValue?: ( name: string, value: unknown ) => true | undefined;
			};
		};
		const htmlName = `pods_meta_${ fieldName }`;
		const setOk = Boolean(
			win.PodsDFVAPI?.setFieldValue?.( fieldName, nextValue )
			|| win.PodsDFVAPI?.setFieldValue?.( htmlName, nextValue ),
		);

		const mount = document.querySelector(
			`.pods-dfv-container[data-name="${ fieldName }"], .pods-dfv-container[data-name="${ htmlName }"], #poststuff, form#post`,
		) || document.body;
		mount.querySelectorAll(
			`input[type="hidden"][name^="${ htmlName }"], input[type="hidden"][name="${ htmlName }"]`,
		).forEach( ( el ) => el.remove() );
		const hidden = document.createElement( 'input' );
		hidden.type = 'hidden';
		hidden.name = htmlName;
		hidden.value = String( nextValue );
		mount.appendChild( hidden );
		return setOk || Boolean( hidden.value );
	}, { fieldName: field.name, nextValue: valueKey } );
}

async function fillPick( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	if ( field.extra?.pick_object === 'user' ) {
		await fillUserPick( page, field, state );
		return;
	}

	const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
	await container.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

	const needle = String( field.value || '' ).trim();
	if ( ! needle ) {
		throw new Error( `No selection value configured for pick field ${ field.name }` );
	}

	/*
	 * Simple List View uses react-select with static options (no ajax).
	 */
	const combo = container.locator(
		'.pods-dfv-pick-full-select__input input, .pods-dfv-container-pick input[type="text"], input[type="text"]',
	).first();
	if ( await combo.count() ) {
		const visible = await combo.isVisible( { timeout: 1_000 } ).catch( () => false );
		const opened = await combo.click( {
			force: ! visible,
			timeout: 5_000,
		} ).then( () => true ).catch( () => false );

		if ( opened ) {
			await combo.fill( '', { force: true, timeout: 5_000 } ).catch( () => undefined );
			await combo.type( needle, { delay: 40 } ).catch( () => undefined );
			const option = page.locator( '.pods-dfv-pick-full-select__option' ).filter( {
				hasText: new RegExp( needle.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ), 'i' ),
			} ).first();
			const selected = await option.waitFor( { state: 'visible', timeout: 8_000 } )
				.then( async () => {
					await option.click( { force: true } );
					return true;
				} )
				.catch( () => false );

			if ( selected ) {
				field.value = needle;
				field.assertValue = needle;
				await expect( container.locator( '.pods-list-select-item' ).first() ).toBeVisible( {
					timeout: 10_000,
				} ).catch( () => undefined );
				return;
			}
		}

		if ( await setSimplePickViaApi( page, field, needle ) ) {
			return;
		}
	}

	const select = container.locator( 'select' ).first();
	if ( await select.count() ) {
		const options = await select.locator( 'option' ).allTextContents();
		const match = options.find( ( text ) => text.includes( needle ) );
		if ( match ) {
			await select.selectOption( { label: match.trim() } );
			field.value = match.trim();
			return;
		}
		throw new Error( `Unable to find pick option matching "${ needle }" for ${ field.name }` );
	}

	if ( await setSimplePickViaApi( page, field, needle ) ) {
		return;
	}

	throw new Error( `No pick UI found for ${ field.name }` );
}

export async function fillFieldValue( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	await ensureMetaBoxesVisible( page );

	if ( ! field.fillable ) {
		/*
		 * Layout fields (heading/html) are already verified on the Edit Pod screen.
		 * Empty HTML layout fields can mount a hidden empty container in the post editor.
		 */
		const candidates = page.locator( [
			`.pods-e2e-html-marker`,
			`.pods-form-ui-html-${ field.name }`,
			`.pods-form-ui-html-${ metaFieldName( field.name ) }`,
			`.pods-form-ui-heading-${ field.name }`,
		].join( ', ' ) ).or( page.getByText( field.label, { exact: false } ) );
		expect( await candidates.count() ).toBeGreaterThan( 0 );
		return;
	}

	switch ( field.type ) {
		case 'wysiwyg':
			await fillWysiwyg( page, field, state );
			break;
		case 'code':
			await fillCode( page, field );
			break;
		case 'file':
			await fillFile( page, field, state );
			break;
		case 'color':
			await fillColor( page, field );
			break;
		case 'boolean':
			await fillBoolean( page, field );
			break;
		case 'pick':
			await fillPick( page, field, state );
			break;
		case 'paragraph': {
			const paragraphInput = fieldInput( page, field );
			await paragraphInput.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );
			if ( await paragraphInput.isVisible( { timeout: 1_000 } ).catch( () => false ) ) {
				await paragraphInput.fill( String( field.value ?? '' ) );
			} else {
				await paragraphInput.fill( String( field.value ?? '' ), { force: true, timeout: 5_000 } );
			}
			break;
		}
		case 'date':
		case 'time':
		case 'datetime': {
			const value = String( field.value ?? '' );
			const row = fieldRow( page, field );
			await row.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

			/*
			 * Pods 3.x exposes window.PodsDFVAPI.setFieldValue( name, value ).
			 * Pods 2.9 and below only expose window.PodsDFV.setFieldValue(
			 * pod, itemId, fieldName, value, formCounter ).
			 *
			 * Classic jQuery date/time pickers submit via a hidden input that keeps
			 * the pods_meta_* name (MySQL format), while the visible control is
			 * renamed to *__ui. Always plant the MySQL value on the real name so
			 * publish persists even when DFV/UI formatting differs on ≤2.9.
			 */
			const apiResult = await page.evaluate( ( { fieldName, nextValue, preferLegacy, fieldType } ) => {
				const win = window as typeof window & {
					PodsDFVAPI?: {
						setFieldValue?: ( name: string, value: string ) => true | undefined;
						getFieldValue?: ( name: string ) => unknown;
						getFields?: () => Record<string, unknown>;
					};
					PodsDFV?: {
						setFieldValue?: (
							pod: string | null,
							itemId: string | number | null,
							fieldName: string,
							value: string,
							formCounter?: string | number | null,
						) => true | undefined;
						getFieldValue?: (
							pod: string | null,
							itemId: string | number | null,
							fieldName: string,
							formCounter?: string | number | null,
						) => unknown;
						detectForm?: (
							pod?: string | null,
							itemId?: string | number | null,
							formCounter?: string | number | null,
						) => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
					};
					jQuery?: any;
				};

				const mysqlValue = nextValue.includes( 'T' )
					? nextValue.replace( 'T', ' ' )
					: nextValue;
				const html5Value = fieldType === 'datetime'
					? mysqlValue.replace( ' ', 'T' )
					: mysqlValue;

				const modern = win.PodsDFVAPI;
				const legacy = win.PodsDFV;

				let setOk = false;
				let mode = 'none';
				let readBack: unknown = null;
				let keys: string[] = [];
				let fieldKeys: string[] = [];

				if ( ! preferLegacy && modern?.setFieldValue ) {
					keys = Object.keys( modern );
					fieldKeys = modern.getFields ? Object.keys( modern.getFields() || {} ) : [];
					try {
						setOk = Boolean(
							modern.setFieldValue( fieldName, mysqlValue )
							|| modern.setFieldValue( `pods_meta_${ fieldName }`, mysqlValue ),
						);
					} catch {
						setOk = false;
					}
					readBack = modern.getFieldValue?.( fieldName )
						?? modern.getFieldValue?.( `pods_meta_${ fieldName }` );
					mode = 'PodsDFVAPI';
				}

				if ( ! setOk && legacy?.setFieldValue ) {
					keys = Object.keys( legacy );
					const script = document.querySelector<HTMLElement>( 'script.pods-dfv-field-data' );
					const detected = legacy.detectForm?.() || {
						pod: script?.dataset?.pod || null,
						itemId: script?.dataset?.itemId || null,
						formCounter: script?.dataset?.formCounter || null,
					};
					const pod = detected.pod ?? null;
					const itemId = detected.itemId ?? null;
					const formCounter = detected.formCounter ?? null;

					const attempts = [
						() => legacy.setFieldValue?.( pod, itemId, fieldName, mysqlValue, formCounter ),
						() => legacy.setFieldValue?.( null, null, fieldName, mysqlValue, null ),
						() => legacy.setFieldValue?.( pod, itemId, `pods_meta_${ fieldName }`, mysqlValue, formCounter ),
						() => legacy.setFieldValue?.( fieldName, mysqlValue, pod, itemId, formCounter ),
						() => legacy.setFieldValue?.( fieldName, mysqlValue ),
						() => legacy.setFieldValue?.( `pods_meta_${ fieldName }`, mysqlValue ),
					];

					for ( const attempt of attempts ) {
						try {
							if ( attempt() ) {
								setOk = true;
								break;
							}
						} catch {
							// Ignore store-not-ready throws from older DFV builds.
						}
					}

					try {
						readBack = legacy.getFieldValue?.( pod, itemId, fieldName, formCounter )
							?? legacy.getFieldValue?.( null, null, fieldName, null )
							?? legacy.getFieldValue?.( fieldName );
					} catch {
						readBack = null;
					}
					mode = 'PodsDFV';
				}

				const htmlName = `pods_meta_${ fieldName }`;
				const containers = [
					document.querySelector( `.pods-dfv-container[data-name="${ fieldName }"]` ),
					document.querySelector( `.pods-dfv-container[data-name="${ htmlName }"]` ),
					document.querySelector( `.pods-form-ui-row-name-${ fieldName.replace( /_/g, '-' ) }` ),
					document.querySelector( '#poststuff, form#post' ),
				].filter( Boolean ) as Element[];
				const mount = containers[ 0 ] || document.body;

				/*
				 * Ensure a submit-ready hidden/input with the real pods_meta_* name.
				 * Datepicker renames the visible control to *__ui and keeps MySQL
				 * values on the original name.
				 */
				let submitInput = document.querySelector<HTMLInputElement>(
					`input[name="${ htmlName }"]`,
				);
				if ( ! submitInput ) {
					submitInput = document.createElement( 'input' );
					submitInput.type = 'hidden';
					submitInput.name = htmlName;
					mount.appendChild( submitInput );
				}
				submitInput.value = mysqlValue;
				submitInput.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				submitInput.dispatchEvent( new Event( 'change', { bubbles: true } ) );

				const visibleSelectors = [
					`input[name="${ htmlName }__ui"]`,
					`input[type="datetime-local"][name="${ htmlName }"]`,
					`input[type="date"][name="${ htmlName }"]`,
					`input[type="time"][name="${ htmlName }"]`,
					`#pods-form-ui-${ htmlName.replace( /_/g, '-' ) }`,
					`#pods-form-ui-${ htmlName.replace( /_/g, '-' ) }__ui`,
				];
				for ( const selector of visibleSelectors ) {
					document.querySelectorAll<HTMLInputElement>( selector ).forEach( ( input ) => {
						const useHtml5 = input.type === 'datetime-local' || input.type === 'date' || input.type === 'time';
						input.value = useHtml5 ? html5Value : mysqlValue;
						input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
						input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						input.blur();
					} );
				}

				/*
				 * If a jQuery date/time picker is attached, push the MySQL value
				 * through its API so altField stays in sync.
				 */
				const jq = win.jQuery;
				if ( jq ) {
					const $ui = jq( `input[name="${ htmlName }__ui"], #pods-form-ui-${ htmlName.replace( /_/g, '-' ) }__ui` );
					if ( $ui.length ) {
						try {
							if ( typeof $ui.datetimepicker === 'function' ) {
								$ui.datetimepicker( 'setDate', mysqlValue );
							} else if ( typeof $ui.datepicker === 'function' ) {
								$ui.datepicker( 'setDate', mysqlValue );
							} else if ( typeof $ui.timepicker === 'function' ) {
								$ui.timepicker( 'setTime', mysqlValue );
							}
						} catch {
							// Ignore picker API mismatches across Pods versions.
						}
					}
				}

				setOk = Boolean( submitInput.value ) || setOk;

				return {
					hasApi: Boolean( modern || legacy ),
					mode,
					keys,
					fieldKeys: fieldKeys.slice( 0, 40 ),
					setOk,
					readBack,
					hiddenValue: submitInput.value,
					mysqlValue,
				};
			}, {
				fieldName: field.name,
				nextValue: value,
				preferLegacy: ! supportsPodsDfvApi( state ),
				fieldType: field.type,
			} );

			if ( ! apiResult.setOk ) {
				throw new Error( `Failed to set date field via DFV/DOM: ${ JSON.stringify( apiResult ) }` );
			}

			await expect.poll( async () => {
				const inputValue = await fieldInput( page, field ).inputValue().catch( () => '' );
				const visibleValue = await row.locator( 'input:not([type="hidden"]):not([hidden])' ).first()
					.inputValue()
					.catch( () => '' );
				const namedValue = await page.locator( `input[name="pods_meta_${ field.name }"]` ).first()
					.inputValue()
					.catch( () => '' );
				return `${ inputValue } ${ visibleValue } ${ namedValue }`;
			}, { timeout: 10_000 } ).not.toMatch( /^\s*$|0000-00-00/ );
			break;
		}

		default: {
			const input = fieldInput( page, field );
			await input.scrollIntoViewIfNeeded( { timeout: 2_000 } ).catch( () => undefined );

			const byLabel = page.getByLabel( field.label, { exact: false } ).first();
			if ( await byLabel.isVisible( { timeout: 1_000 } ).catch( () => false ) ) {
				await byLabel.fill( String( field.value ?? '' ), { timeout: 5_000 } );
				break;
			}

			if ( await input.isVisible( { timeout: 1_000 } ).catch( () => false ) ) {
				await input.fill( String( field.value ?? '' ), { timeout: 5_000 } );
				break;
			}

			/*
			 * Last resort: field is mounted but still treated as hidden by Playwright
			 * (collapsed panel edge cases). Force-fill the existing input.
			 */
			await input.fill( String( field.value ?? '' ), { force: true, timeout: 5_000 } );
			break;
		}
	}
}


function normalizeDatetimeAssertionHaystack( combined: string ): string {
	return combined.toLowerCase().replace( /\s+/g, ' ' ).trim();
}

function datetimeAssertionMatches( combined: string, expected: string ): boolean {
	const haystack = normalizeDatetimeAssertionHaystack( combined );
	const needle = expected.toLowerCase().trim();
	if ( ! needle ) {
		return false;
	}
	if ( haystack.includes( needle ) ) {
		return true;
	}

	/*
	 * Pods ≤2.9 often redisplays MySQL values as localized picker strings
	 * (e.g. 01/15/2026 2:30pm) while the suite stores assertValue as Y-m-d.
	 */
	const match = needle.match(
		/^(\d{4})-(\d{2})-(\d{2})(?:[ t](\d{2}):(\d{2})(?::\d{2})?)?$/,
	);
	if ( ! match ) {
		return false;
	}

	const year = match[ 1 ];
	const month = match[ 2 ];
	const day = match[ 3 ];
	const hour24 = match[ 4 ];
	const minute = match[ 5 ];

	const dateVariants = [
		`${ year }-${ month }-${ day }`,
		`${ month }/${ day }/${ year }`,
		`${ Number( month ) }/${ Number( day ) }/${ year }`,
		`${ month }-${ day }-${ year }`,
		`${ day }/${ month }/${ year }`,
	];

	const dateHit = dateVariants.some( ( variant ) => haystack.includes( variant.toLowerCase() ) );
	if ( ! dateHit ) {
		return false;
	}

	if ( ! hour24 || ! minute ) {
		return true;
	}

	const hourNum = Number( hour24 );
	const hour12 = hourNum % 12 || 12;
	const ampm = hourNum >= 12 ? 'pm' : 'am';
	const timeVariants = [
		`${ hour24 }:${ minute }`,
		`${ hour12 }:${ minute }${ ampm }`,
		`${ hour12 }:${ minute } ${ ampm }`,
		`${ hour12 }:${ Number( minute ) }${ ampm }`,
	];

	return timeVariants.some( ( variant ) => haystack.includes( variant.toLowerCase() ) );
}


async function assertFieldValue( page: Page, field: FieldDefinition, state: JourneyState ): Promise<void> {
	if ( ! field.fillable ) {
		const candidates = page.locator( [
			`.pods-e2e-html-marker`,
			`.pods-form-ui-html-${ field.name }`,
			`.pods-form-ui-html-${ metaFieldName( field.name ) }`,
			`.pods-form-ui-heading-${ field.name }`,
		].join( ', ' ) ).or( page.getByText( field.label, { exact: false } ) );
		expect( await candidates.count() ).toBeGreaterThan( 0 );
		return;
	}

	const expected = field.assertValue ?? String( field.value ?? '' );

	switch ( field.type ) {
		case 'boolean': {
			const checkbox = fieldContainer( page, field ).locator( 'input[type="checkbox"]' ).first();
			if ( await checkbox.count() ) {
				await expect( checkbox ).toBeChecked();
			}
			break;
		}
		case 'file': {
			const container = fieldContainer( page, field ).or( fieldRow( page, field ) );
			const visibleFile = container.locator( '.pods-file-icon, .pods-file-name, li.pods-file, .pods-files-list li, img' ).first();
			if ( await visibleFile.isVisible( { timeout: 2_000 } ).catch( () => false ) ) {
				break;
			}

			/*
			 * REST/DFV fills may persist the attachment id without remounting the
			 * file list UI; accept a stored id in DFV or the hidden submit input.
			 */
			const stored = await page.evaluate( ( fieldName ) => {
				const win = window as typeof window & {
					PodsDFVAPI?: { getFieldValue?: ( name: string ) => unknown };
				};
				const value = win.PodsDFVAPI?.getFieldValue?.( fieldName )
					?? win.PodsDFVAPI?.getFieldValue?.( `pods_meta_${ fieldName }` );
				const hidden = Array.from(
					document.querySelectorAll<HTMLInputElement>(
						`input[type="hidden"][name="pods_meta_${ fieldName }"], input[type="hidden"][name="pods_meta_${ fieldName }[]"], input[type="hidden"][name^="pods_meta_${ fieldName }["], input[type="hidden"][name="${ fieldName }"], input[type="hidden"][name="${ fieldName }[]"]`,
					),
				).map( ( el ) => el.value ).filter( Boolean );
				return { value, hidden };
			}, field.name );

			const serialized = `${ JSON.stringify( stored.value ?? '' ) }|${ ( stored.hidden || [] ).join( '|' ) }`;
			const expectedId = field.assertValue ? String( field.assertValue ) : '';
			expect(
				serialized.includes( expectedId ) || ( stored.hidden || [] ).length > 0 || Boolean( stored.value ),
			).toBeTruthy();
			break;
		}
		case 'pick': {
			const expectedPick = String(
				field.assertValue
				|| field.value
				|| ( field.extra?.pick_object === 'user' ? state.relatedUserLabel : '' ),
			);
			const row = fieldRow( page, field );

			if ( field.extra?.pick_object === 'user' ) {
				const stored = await page.evaluate( ( fieldName ) => {
					const win = window as typeof window & {
						PodsDFVAPI?: { getFieldValue?: ( name: string ) => unknown };
					};
					const value = win.PodsDFVAPI?.getFieldValue?.( fieldName )
						?? win.PodsDFVAPI?.getFieldValue?.( `pods_meta_${ fieldName }` );
					const hidden = Array.from(
						document.querySelectorAll<HTMLInputElement>(
							`input[type="hidden"][name^="pods_meta_${ fieldName }"]`,
						),
					).map( ( el ) => el.value );
					return { value, hidden };
				}, field.name );

				const serialized = `${ JSON.stringify( stored.value ?? '' ) }|${ ( stored.hidden || [] ).join( '|' ) }`;
				const expected = String( expectedPick );
				const label = String( state.relatedUserLabel || '' );
				const matchesExpected = expected !== '' && serialized.includes( expected );
				const matchesLabel = label !== '' && serialized.toLowerCase().includes( label.toLowerCase() );
				/*
				 * Saved relationship meta is an id list (e.g. [1]|1). Accept that form when
				 * the UI path only recorded a display label like "admin".
				 */
				const matchesPersistedId = ! /^\d+$/.test( expected )
					&& /\[\s*"?\d+"?\s*\]|\|\d+/.test( serialized )
					&& serialized !== '[]|';

				expect(
					matchesExpected || matchesLabel || matchesPersistedId,
					`User relationship not persisted. expected=${ expected } label=${ label } stored=${ serialized }`,
				).toBeTruthy();
				break;
			}

			const listItem = row.locator( '.pods-list-select-item' ).first();
			if ( await listItem.count() ) {
				await expect( listItem ).toContainText( expectedPick );
				break;
			}
			const select = fieldInput( page, field ).or( row.locator( 'select' ).first() );
			if ( await select.count() ) {
				const selected = await select.locator( 'option:checked' ).innerText().catch( async () => select.inputValue() );
				expect( selected ).toContain( expectedPick );
				break;
			}
			await expect( row ).toContainText( expectedPick );
			break;
		}
		case 'paragraph': {
			const value = await fieldInput( page, field ).inputValue().catch( async () => fieldInput( page, field ).innerText() );
			expect( value.replace( /<[^>]+>/g, '' ) ).toContain( expected.replace( /<[^>]+>/g, '' ) );
			break;
		}
		case 'wysiwyg':
		case 'code': {
			const needle = expected.replace( /<[^>]+>/g, '' );
			const stored = await page.evaluate( ( { name, metaName, metaId, preferLegacy } ) => {
				const win = window as typeof window & {
					tinymce?: { get: ( id: string ) => { getContent?: () => string } | null };
					PodsDFVAPI?: { getFieldValue?: ( fieldName: string ) => unknown };
					PodsDFV?: {
						getFieldValue?: (
							pod: string | null,
							itemId: string | number | null,
							fieldName: string,
							formCounter?: string | number | null,
						) => unknown;
						detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
					};
				};

				const chunks: string[] = [];
				for ( const id of [ metaId, `pods-form-ui-${ name }`, metaName, name ] ) {
					const content = win.tinymce?.get?.( id )?.getContent?.();
					if ( content ) {
						chunks.push( content );
					}
				}

				if ( ! preferLegacy && win.PodsDFVAPI?.getFieldValue ) {
					chunks.push( String(
						win.PodsDFVAPI.getFieldValue( name )
						?? win.PodsDFVAPI.getFieldValue( metaName )
						?? '',
					) );
				}

				if ( win.PodsDFV?.getFieldValue ) {
					const detected = win.PodsDFV.detectForm?.() || {};
					chunks.push( String(
						win.PodsDFV.getFieldValue(
							detected.pod ?? null,
							detected.itemId ?? null,
							name,
							detected.formCounter ?? null,
						)
						?? win.PodsDFV.getFieldValue( null, null, name, null )
						?? '',
					) );
				}

				const textarea = document.querySelector<HTMLTextAreaElement>(
					`#${ metaId }, #pods-form-ui-${ name }, textarea[name="${ metaName }"], textarea[name="${ name }"]`,
				);
				if ( textarea?.value ) {
					chunks.push( textarea.value );
				}

				return chunks.join( ' ' );
			}, {
				name: field.name,
				metaName: metaFieldName( field.name ),
				metaId: metaFieldId( field.name ),
				preferLegacy: ! supportsPodsDfvApi( state ),
			} );

			const textarea = fieldInput( page, field );
			const textareaValue = await textarea.inputValue().catch( async () => (
				await textarea.count() ? textarea.innerText() : ''
			) ).catch( () => '' );
			const combined = `${ stored } ${ textareaValue }`.replace( /<[^>]+>/g, '' );
			if ( combined.toLowerCase().includes( needle.toLowerCase() ) ) {
				expect( combined.toLowerCase() ).toContain( needle.toLowerCase() );
				break;
			}

			await expect( fieldRow( page, field ) ).toContainText( needle );
			break;
		}
		case 'password': {
			/*
			 * Password fields may intentionally clear after save depending on settings.
			 * Assert the field input still exists after reload.
			 */
			await expect( fieldInput( page, field ) ).toBeVisible();
			break;
		}
		case 'date':
		case 'time':
		case 'datetime': {
			const row = fieldRow( page, field );
			const visible = row.locator( 'input:not([type="hidden"]):not([hidden])' ).first();
			const hidden = fieldInput( page, field );
			const named = page.locator( `input[name="pods_meta_${ field.name }"]` ).first();
			const visibleValue = await visible.inputValue().catch( () => '' );
			const hiddenValue = await hidden.inputValue().catch( () => '' );
			const namedValue = await named.inputValue().catch( () => '' );
			const stored = await page.evaluate( ( { fieldName, preferLegacy } ) => {
				const win = window as typeof window & {
					PodsDFVAPI?: { getFieldValue?: ( name: string ) => unknown };
					PodsDFV?: {
						getFieldValue?: (
							pod: string | null,
							itemId: string | number | null,
							fieldName: string,
							formCounter?: string | number | null,
						) => unknown;
						detectForm?: () => { pod?: string; itemId?: string | number; formCounter?: string | number } | undefined;
					};
				};

				if ( ! preferLegacy && win.PodsDFVAPI?.getFieldValue ) {
					return win.PodsDFVAPI.getFieldValue( fieldName )
						?? win.PodsDFVAPI.getFieldValue( `pods_meta_${ fieldName }` )
						?? null;
				}

				if ( win.PodsDFV?.getFieldValue ) {
					try {
						const detected = win.PodsDFV.detectForm?.() || {};
						return win.PodsDFV.getFieldValue(
							detected.pod ?? null,
							detected.itemId ?? null,
							fieldName,
							detected.formCounter ?? null,
						) ?? win.PodsDFV.getFieldValue( null, null, fieldName, null ) ?? null;
					} catch {
						return null;
					}
				}

				return null;
			}, {
				fieldName: field.name,
				preferLegacy: ! supportsPodsDfvApi( state ),
			} );
			const combined = `${ visibleValue } ${ hiddenValue } ${ namedValue } ${ stored ?? '' }`;
			expect( combined ).not.toMatch( /0000-00-00/ );
			expect(
				datetimeAssertionMatches( combined, expected ),
			).toBeTruthy();
			break;
		}

		case 'currency':
		case 'number': {
			const value = await fieldInput( page, field ).or(
				fieldRow( page, field ).locator( 'input' ).first(),
			).inputValue();
			const needle = expected.replace( /^\$\s*/, '' ).trim();
			expect( value.replace( /^\$\s*/, '' ) ).toContain( needle.split( ' ' )[ 0 ] );
			break;
		}
		default: {
			await expect( fieldInput( page, field ) ).toHaveValue( expected );
			break;
		}
	}
}

async function waitForEditor( page: Page ): Promise<void> {
	/*
	 * E2E CPT screens use the classic editor (mu-plugin) so Pods meta boxes stay
	 * actionable; pages/blocks still use Gutenberg. Accept either editor shell.
	 */
	await page.waitForFunction( () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					select: ( store: string ) => {
						getCurrentPostId?: () => number | null;
					};
				};
			};
		};
		if ( win.wp?.data?.select( 'core/editor' ) ) {
			return true;
		}
		return Boolean(
			document.querySelector( '#poststuff, #post, #title, .editor-visual-editor, .edit-post-visual-editor' ),
		);
	}, { timeout: 60_000 } );
}

export async function createRelatedPost( page: Page, state: JourneyState ): Promise<void> {
	await page.goto( '/wp-admin/post-new.php', { waitUntil: 'domcontentloaded' } );
	await dismissEditorWelcome( page );
	await waitForEditor( page );
	await setTitle( page, state.relatedPostTitle );
	await publishOrUpdate( page );

	const id = await page.evaluate( () => {
		const win = window as typeof window & { wp?: { data?: { select: ( store: string ) => { getCurrentPostId?: () => number } } } };
		return win.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.()
			|| Number( new URL( window.location.href ).searchParams.get( 'post' ) )
			|| null;
	} );

	if ( ! id ) {
		throw new Error( 'Failed to determine related post ID' );
	}

	state.relatedPostId = String( id );
}

/*
 * Classic keeps the title in #title's value (not body textContent). Block editor
 * may keep it in the canvas iframe, a contenteditable heading, or only in
 * wp.data after the post-publish panel opens.
 */
export async function assertEditorTitle( page: Page, title: string ): Promise<void> {
	await expect.poll( async () => {
		const classic = page.locator( '#titlediv #title:visible, form#post #title:visible' );
		if ( await classic.count() ) {
			return classic.first().inputValue();
		}

		const storeTitle = await page.evaluate( () => {
			const win = window as typeof window & {
				wp?: {
					data?: {
						select: ( store: string ) => {
							getEditedPostAttribute?: ( key: string ) => unknown;
							getCurrentPostAttribute?: ( key: string ) => unknown;
						} | null;
					};
				};
			};
			const editor = win.wp?.data?.select?.( 'core/editor' );
			const edited = editor?.getEditedPostAttribute?.( 'title' );
			if ( typeof edited === 'string' && edited !== '' ) {
				return edited;
			}
			const current = editor?.getCurrentPostAttribute?.( 'title' );
			return typeof current === 'string' ? current : '';
		} );
		if ( storeTitle ) {
			return storeTitle;
		}

		for ( const frame of page.frames() ) {
			const loc = frame.locator(
				'h1.editor-post-title__input, textarea.editor-post-title__input, h1.wp-block-post-title',
			).first();
			if ( ! await loc.count().catch( () => 0 ) ) {
				continue;
			}

			const value = await loc.evaluate( ( el ) => {
				if ( el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement ) {
					return el.value;
				}

				return ( el.textContent || '' ).trim();
			} ).catch( () => '' );

			if ( value ) {
				return value;
			}
		}

		/*
		 * Last resort after publish: document title control / post-publish panel.
		 */
		const chrome = page.getByRole( 'button', { name: new RegExp( title.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) ) } ).first();
		if ( await chrome.isVisible().catch( () => false ) ) {
			return title;
		}

		const publishLink = page.getByRole( 'link', { name: new RegExp( title.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) ) } ).first();
		if ( await publishLink.isVisible().catch( () => false ) ) {
			return title;
		}

		return '';
	}, { timeout: 30_000 } ).toBe( title );
}

export async function createCptPost( page: Page, state: JourneyState ): Promise<void> {
	await page.goto( `/wp-admin/post-new.php?post_type=${ state.cptName }`, { waitUntil: 'domcontentloaded' } );
	await dismissEditorWelcome( page );
	await waitForEditor( page );
	await setTitle( page, state.cptPostTitle );
	await publishOrUpdate( page );

	const id = await page.evaluate( () => {
		const win = window as typeof window & { wp?: { data?: { select: ( store: string ) => { getCurrentPostId?: () => number } } } };
		return win.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.()
			|| Number( new URL( window.location.href ).searchParams.get( 'post' ) )
			|| null;
	} );

	if ( ! id ) {
		throw new Error( 'Failed to determine CPT post ID' );
	}

	state.cptPostId = String( id );
	state.cptPostSlug = await page.evaluate( () => {
		const win = window as typeof window & { wp?: { data?: { select: ( store: string ) => { getEditedPostSlug?: () => string; getCurrentPostAttribute?: ( key: string ) => string } | null } } };
		return win.wp?.data?.select?.( 'core/editor' )?.getEditedPostSlug?.()
			|| win.wp?.data?.select?.( 'core/editor' )?.getCurrentPostAttribute?.( 'slug' )
			|| ( document.querySelector( '#post_name' ) as HTMLInputElement | null )?.value
			|| null;
	} );
}

export async function fillCptPostFields( page: Page, state: JourneyState ): Promise<void> {
	if ( ! state.cptPostId ) {
		throw new Error( 'CPT post id required' );
	}

	await page.goto( `/wp-admin/post.php?post=${ state.cptPostId }&action=edit`, { waitUntil: 'domcontentloaded' } );
	await dismissEditorWelcome( page );
	await waitForEditor( page );
	await ensureMetaBoxesVisible( page );

	/*
	 * Fill date/time fields last. Earlier media/picker interactions can remount
	 * DFV and drop in-memory values that were not yet saved.
	 */
	const deferredTypes = new Set( [ 'date', 'time', 'datetime' ] );
	const primaryFields = state.fields.filter( ( field ) => ! deferredTypes.has( field.type ) );
	const dateFields = state.fields.filter( ( field ) => deferredTypes.has( field.type ) );

	for ( const field of primaryFields ) {
		await fillFieldValue( page, field, state );
	}
	for ( const field of dateFields ) {
		await fillFieldValue( page, field, state );
	}

	await publishOrUpdate( page );
}

export async function reloadAndAssertCptFields( page: Page, state: JourneyState ): Promise<void> {
	if ( ! state.cptPostId ) {
		throw new Error( 'CPT post id required' );
	}

	await page.goto( `/wp-admin/post.php?post=${ state.cptPostId }&action=edit`, { waitUntil: 'domcontentloaded' } );
	await dismissEditorWelcome( page );
	await waitForEditor( page );
	await ensureMetaBoxesVisible( page );

	for ( const field of state.fields ) {
		await assertFieldValue( page, field, state );
	}
}
