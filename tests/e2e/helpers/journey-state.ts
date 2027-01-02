export type FieldTypeSlug =
	| 'text'
	| 'website'
	| 'paragraph'
	| 'wysiwyg'
	| 'datetime'
	| 'file'
	| 'pick'
	| 'boolean';

export type FieldDefinition = {
	type: FieldTypeSlug;
	label: string;
	name: string;
	fillable: boolean;
	value?: string | number | boolean;
	assertValue?: string;
	extra?: Record<string, string>;
};

export type JourneyState = {
	runId: string;
	podsVersion: string;
	cptSingular: string;
	cptPlural: string;
	cptName: string;
	cptPodId: string | null;
	extendedPostPodId: string | null;
	extendedPostCreatedByUs: boolean;
	cptPostId: string | null;
	cptPostTitle: string;
	cptPostSlug: string | null;
	pageId: string | null;
	pageTitle: string;
	pageUrl: string | null;
	relatedPostId: string | null;
	relatedPostTitle: string;
	relatedUserLabel: string;
	fields: FieldDefinition[];
	viewInstalled: boolean;
	includeRelatedItemListBlock: boolean;
};

export function createRunId(): string {
	return Date.now().toString().slice( -8 );
}

export function buildFieldDefinitions( runId: string ): FieldDefinition[] {
	const prefix = `e2e_${ runId }`;

	return [
		{
			type: 'text',
			label: 'E2E Text',
			name: `${ prefix }_text`,
			fillable: true,
			value: `Text value ${ runId }`,
		},
		{
			type: 'paragraph',
			label: 'E2E Paragraph HTML',
			name: `${ prefix }_paragraph`,
			fillable: true,
			value: `<p>Paragraph with <strong>HTML</strong> ${ runId }</p>`,
			assertValue: `Paragraph with HTML ${ runId }`,
			extra: {
				paragraph_allow_html: '1',
			},
		},
		{
			type: 'wysiwyg',
			label: 'E2E Wysiwyg',
			name: `${ prefix }_wysiwyg`,
			fillable: true,
			value: `Wysiwyg value ${ runId }`,
			assertValue: `Wysiwyg value ${ runId }`,
			extra: {
				wysiwyg_editor: 'tinymce',
			},
		},
		{
			type: 'file',
			label: 'E2E File',
			name: `${ prefix }_file`,
			fillable: true,
			value: 'sample.png',
			extra: {
				file_uploader: 'attachment',
			},
		},
		{
			type: 'datetime',
			label: 'E2E Datetime',
			name: `${ prefix }_datetime`,
			fillable: true,
			value: '2026-01-15 14:30:00',
			assertValue: '2026-01-15',
			extra: {
				html5: '1',
			},
		},
		{
			type: 'pick',
			label: 'E2E Simple Relationship',
			name: `${ prefix }_simple`,
			fillable: true,
			value: 'Alpha',
			assertValue: 'Alpha',
			extra: {
				pick_object: 'custom-simple',
				pick_custom: "alpha|Alpha\nbeta|Beta\ngamma|Gamma",
				pick_format_type: 'single',
				pick_format_single: 'list',
			},
		},
		{
			type: 'pick',
			label: 'E2E User Relationship',
			name: `${ prefix }_users`,
			fillable: true,
			value: '',
			extra: {
				pick_object: 'user',
				pick_format_type: 'multi',
				pick_format_multi: 'list',
			},
		},
		{
			type: 'website',
			label: 'E2E Website',
			name: `${ prefix }_website`,
			fillable: true,
			value: 'https://example.com/pods-e2e',
		},
		{
			type: 'boolean',
			label: 'E2E Yes No',
			name: `${ prefix }_boolean`,
			fillable: true,
			value: true,
			assertValue: 'Yes',
			extra: {
				boolean_format_type: 'checkbox',
			},
		},
	];
}

export function createJourneyState( runId: string = createRunId() ): JourneyState {
	return {
		runId,
		podsVersion: '',
		cptSingular: `E2E Item ${ runId }`,
		cptPlural: `E2E Items ${ runId }`,
		cptName: `e2e_item_${ runId }`,
		cptPodId: null,
		extendedPostPodId: null,
		extendedPostCreatedByUs: false,
		cptPostId: null,
		cptPostTitle: `E2E CPT Post ${ runId }`,
		cptPostSlug: null,
		pageId: null,
		pageTitle: `E2E Blocks Page ${ runId }`,
		pageUrl: null,
		relatedPostId: null,
		relatedPostTitle: `E2E Related Post ${ runId }`,
		relatedUserLabel: '',
		fields: buildFieldDefinitions( runId ),
		viewInstalled: false,
		includeRelatedItemListBlock: false,
	};
}
