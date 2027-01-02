import type { Page } from '@playwright/test';
import { expect } from '@playwright/test';
import {
	getLocalConfig,
	getViewFixtureSourcePath,
	getViewFixtureThemePath,
	getViewFixtureThemeRelativePath,
} from './config';
import type { JourneyState } from './journey-state';
import { supportsRelatedItemListBlock } from './pods-version';
import fs from 'fs';

async function dismissEditorWelcome( page: Page ): Promise<void> {
	/*
	 * Newer WP shows a "Choose a pattern" starter modal on new pages. It can
	 * appear after the editor boots, so retry closing overlays briefly.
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

	await page.evaluate( () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					dispatch: ( store: string ) => {
						set?: ( scope: string, name: string, value: unknown ) => void;
					} | null;
				};
			};
		};
		const prefs = win.wp?.data?.dispatch?.( 'core/preferences' );
		prefs?.set?.( 'core', 'welcomeGuide', false );
		prefs?.set?.( 'core', 'welcomeGuidePage', false );
		prefs?.set?.( 'core/edit-post', 'welcomeGuide', false );
	} ).catch( () => undefined );

	const exitCodeEditor = page.getByRole( 'button', { name: /Exit code editor/i } )
		.or( page.getByRole( 'link', { name: /Exit code editor/i } ) )
		.first();
	if ( await exitCodeEditor.isVisible().catch( () => false ) ) {
		await exitCodeEditor.click().catch( () => undefined );
	}
}

async function waitForBlockEditor( page: Page ): Promise<void> {
	await page.waitForFunction( () => {
		const win = window as typeof window & { wp?: { data?: { select: ( store: string ) => unknown }; blocks?: unknown } };
		return Boolean( win.wp?.data && win.wp?.blocks );
	}, { timeout: 60_000 } );
}

async function waitForPublished( page: Page ): Promise<void> {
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

		return ! editor.isSavingPost?.()
			&& Boolean( editor.getCurrentPostId?.() )
			&& Boolean( editor.isCurrentPostPublished?.() || new URL( window.location.href ).searchParams.get( 'post' ) );
	}, { timeout: 60_000 } );
}

async function publishPage( page: Page ): Promise<void> {
	await dismissEditorWelcome( page );

	/*
	 * Prefer the editor data store. The pre-publish sidebar often parks the
	 * confirm Publish button below the viewport (especially with List View open),
	 * which makes UI clicks flaky even with force: true.
	 */
	const publishedViaStore = await page.evaluate( async () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					dispatch: ( store: string ) => {
						disablePublishSidebar?: () => void;
						editPost?: ( edits: Record<string, unknown> ) => void;
						savePost?: () => void | Promise<unknown>;
						set?: ( scope: string, name: string, value: unknown ) => void;
					} | null;
				};
			};
		};

		const editorDispatch = win.wp?.data?.dispatch?.( 'core/editor' );
		const prefsDispatch = win.wp?.data?.dispatch?.( 'core/preferences' );
		editorDispatch?.disablePublishSidebar?.();
		prefsDispatch?.set?.( 'core', 'isPublishSidebarEnabled', false );
		prefsDispatch?.set?.( 'core/edit-post', 'isPublishSidebarEnabled', false );

		if ( ! editorDispatch?.editPost || ! editorDispatch?.savePost ) {
			return false;
		}

		editorDispatch.editPost( { status: 'publish' } );
		await Promise.resolve( editorDispatch.savePost() );
		return true;
	} ).catch( () => false );

	if ( publishedViaStore ) {
		await waitForPublished( page );
		return;
	}

	const toggle = page.locator(
		'button.editor-post-publish-panel__toggle, button.editor-post-publish-button__button',
	).first();
	await expect( toggle ).toBeEnabled( { timeout: 60_000 } );
	await toggle.click( { force: true } );

	const confirm = page.locator(
		'.editor-post-publish-panel button.editor-post-publish-button__button',
	).first();
	if ( await confirm.count() ) {
		await expect( confirm ).toBeEnabled( { timeout: 30_000 } );
		await confirm.evaluate( ( el: HTMLElement ) => {
			el.scrollIntoView( { block: 'center', inline: 'nearest' } );
			el.click();
		} );
	}

	await waitForPublished( page );
	await page.locator( '.editor-post-publish-button.is-busy' ).waitFor( {
		state: 'hidden',
		timeout: 60_000,
	} ).catch( () => undefined );
}

export function installViewFixture( state: JourneyState ): void {
	const destination = getViewFixtureThemePath();
	fs.copyFileSync( getViewFixtureSourcePath(), destination );
	state.viewInstalled = true;
}

export function removeViewFixture( state: JourneyState ): void {
	const destination = getViewFixtureThemePath();
	if ( fs.existsSync( destination ) ) {
		fs.unlinkSync( destination );
	}
	state.viewInstalled = false;
}

export async function createBlocksPage( page: Page, state: JourneyState ): Promise<void> {
	if ( ! state.cptPostId ) {
		throw new Error( 'CPT post id is required before creating the blocks page' );
	}

	installViewFixture( state );

	const textField = state.fields.find( ( field ) => field.type === 'text' );
	const pickField = state.fields.find(
		( field ) => field.type === 'pick' && field.extra?.pick_object === 'user',
	) || state.fields.find( ( field ) => field.type === 'pick' );
	const viewPath = getViewFixtureThemeRelativePath();
	const itemSlug = state.cptPostId;
	const templateCustom = [
		'<div class="pods-e2e-single">',
		'<h2>{@post_title}</h2>',
		textField ? `<p class="pods-e2e-text">{@${ textField.name }}</p>` : '',
		'</div>',
	].join( '' );

	await page.goto( '/wp-admin/post-new.php?post_type=page', { waitUntil: 'domcontentloaded' } );
	await waitForBlockEditor( page );
	await dismissEditorWelcome( page );

	const titled = await page.evaluate( ( nextTitle ) => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					dispatch: ( store: string ) => { editPost?: ( edits: Record<string, unknown> ) => void };
					select: ( store: string ) => { getEditedPostAttribute?: ( key: string ) => unknown };
				};
			};
		};
		win.wp?.data?.dispatch( 'core/editor' ).editPost?.( { title: nextTitle } );
		return win.wp?.data?.select( 'core/editor' ).getEditedPostAttribute?.( 'title' ) === nextTitle;
	}, state.pageTitle );

	if ( ! titled ) {
		const title = page.locator( 'h1.editor-post-title__input, textarea.editor-post-title__input, textarea[placeholder="Add title"]' ).first();
		await title.fill( state.pageTitle );
	}

	/*
	 * Related Item List landed in Pods 3.2+. Older releases omit that block type.
	 */
	const wantRelatedList = supportsRelatedItemListBlock( state );
	state.includeRelatedItemListBlock = wantRelatedList;

	const inserted = await page.evaluate( ( args ) => {
		const win = window as typeof window & {
			wp: {
				blocks: {
					createBlock: ( name: string, attrs?: Record<string, unknown> ) => unknown;
					getBlockType?: ( name: string ) => unknown;
				};
				data: {
					dispatch: ( store: string ) => {
						resetBlocks?: ( blocks: unknown[] ) => void;
						insertBlocks?: ( blocks: unknown[] ) => void;
					};
				};
			};
		};

		const { createBlock, getBlockType } = win.wp.blocks;
		/*
		 * Pod pick attributes are Gutenberg objects ({ label, value }), not bare strings.
		 * Passing a string gets dropped on save, which falls back to the current page.
		 */
		const podName = {
			label: args.podName,
			value: args.podName,
		};
		const blocks = [
			createBlock( 'pods/pods-block-single', {
				name: podName,
				slug: args.itemSlug,
				template_custom: args.templateCustom,
			} ),
			createBlock( 'pods/pods-block-single-list-fields', {
				name: podName,
				slug: args.itemSlug,
				display_fields: args.textFieldName || '',
			} ),
			createBlock( 'pods/pods-block-list', {
				name: podName,
				template_custom: '<div class="pods-e2e-list-item">{@post_title}</div>',
				limit: 10,
			} ),
		];

		const relatedBlockName = 'pods/pods-block-related-list';
		if ( args.includeRelatedList && getBlockType?.( relatedBlockName ) ) {
			blocks.push( createBlock( relatedBlockName, {
				name: podName,
				slug: args.itemSlug,
				related_field: args.pickFieldName || '',
				template_custom: '<div class="pods-e2e-related-item">{@display_name}</div>',
			} ) );
		}

		blocks.push(
			createBlock( 'pods/pods-block-field', {
				name: podName,
				slug: args.itemSlug,
				field: args.textFieldName || 'post_title',
			} ),
			createBlock( 'pods/pods-block-form', {
				name: podName,
				fields: args.textFieldName || '',
			} ),
			createBlock( 'pods/pods-block-view', {
				view: args.viewPath,
			} ),
		);

		win.wp.data.dispatch( 'core/block-editor' ).resetBlocks?.( blocks );
		return {
			count: blocks.length,
			includedRelatedList: Boolean(
				args.includeRelatedList && getBlockType?.( relatedBlockName ),
			),
		};
	}, {
		podName: state.cptName,
		itemSlug,
		templateCustom,
		textFieldName: textField?.name || '',
		pickFieldName: pickField?.name || '',
		viewPath,
		includeRelatedList: wantRelatedList,
	} );

	state.includeRelatedItemListBlock = inserted.includedRelatedList;
	const expectedCount = inserted.includedRelatedList ? 7 : 6;
	expect( inserted.count ).toBe( expectedCount );
	await dismissEditorWelcome( page );
	await publishPage( page );

	const meta = await page.evaluate( () => {
		const win = window as typeof window & {
			wp?: {
				data?: {
					select: ( store: string ) => {
						getCurrentPostId?: () => number;
						getPermalink?: () => string;
					};
				};
			};
		};
		return {
			id: win.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.() || null,
			url: win.wp?.data?.select( 'core/editor' )?.getPermalink?.() || null,
		};
	} );

	if ( ! meta.id ) {
		throw new Error( 'Failed to determine blocks page ID' );
	}

	state.pageId = String( meta.id );
	state.pageUrl = meta.url;
}

export async function assertFrontendBlocks( page: Page, state: JourneyState ): Promise<void> {
	const url = state.pageUrl || ( state.pageId ? `/?page_id=${ state.pageId }` : null );
	if ( ! url ) {
		throw new Error( 'Page URL/id required for frontend assertions' );
	}

	/*
	 * Confirm the theme fixture is still present before asserting View output.
	 */
	const viewPath = getViewFixtureThemePath();
	if ( ! fs.existsSync( viewPath ) ) {
		throw new Error( `Pods View fixture missing at ${ viewPath }` );
	}

	await page.goto( url, { waitUntil: 'domcontentloaded' } );

	const textField = state.fields.find( ( field ) => field.type === 'text' );

	/*
	 * Pods PHP-rendered blocks do not keep Gutenberg wrapper classes on the
	 * frontend. Assert via our template markers and real form markup instead.
	 */
	await expect( page.locator( '.pods-e2e-single' ).first() ).toContainText( state.cptPostTitle, { timeout: 30_000 } );
	if ( textField?.value ) {
		await expect( page.locator( '.pods-e2e-text' ).first() ).toContainText( String( textField.value ) );
		await expect( page.locator( 'main, .entry-content, article' ).first() ).toContainText( String( textField.value ) );
	}

	await expect( page.locator( '.pods-e2e-list-item' ).first() ).toContainText( state.cptPostTitle );

	if ( state.includeRelatedItemListBlock ) {
		const relatedNeedle = state.relatedUserLabel || state.relatedPostTitle;
		if ( relatedNeedle ) {
			await expect( page.locator( '.pods-e2e-related-item' ).first() ).toContainText( relatedNeedle );
		}
	}

	await expect( page.locator( 'form.pods-form, .pods-form-front, .pods-form' ).first() ).toBeVisible();
	await expect( page.locator( '.pods-e2e-view-marker' ).first() ).toContainText( 'PODS_E2E_VIEW_OK' );

	/*
	 * Keep config referenced so theme path mismatches are obvious in failures.
	 */
	expect( getLocalConfig().activeTheme ).toBeTruthy();
}
