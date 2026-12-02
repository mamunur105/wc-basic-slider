/**
 * Slider Settings editor: tabs, fields, the hidden payload field and the result of the last save.
 */
import { createElement, Fragment, useEffect, useMemo, useRef, useState } from '@wordpress/element';
import type { KeyboardEvent } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { EditorContext } from '../context';
import { errorMessage } from '../messages';
import { buildPayload, fieldsFromServer, splitPath } from '../model';
import type { Bootstrap, Fields, ImageInfo, LayoutItem, ResultRecord, Value } from '../types';
import { FieldControl, visible } from './Control';

/**
 * Inline error messages by path. Errors inside a repeater that was not saved are shown on the repeater itself,
 * because their row positions refer to the rejected submission, not to the rows shown now.
 *
 * @param data   Bootstrap.
 * @param record Result record.
 */
function inlineErrors(data: Bootstrap, record: ResultRecord | null): Record<string, string[]> {
	const errors: Record<string, string[]> = {};
	(record ? record.errors : []).forEach((error) => {
		const root = String(splitPath(error.field)[0] || '');
		const schema = data.schema[root];
		if (!schema) {
			return;
		}
		const key = schema.type === 'complex' && !record!.saved_fields.includes(root) ? root : error.field;
		(errors[key] = errors[key] || []).push(errorMessage(error.code));
	});
	return errors;
}

/**
 * Readable name of an error path, e.g. "Add Slider Items › Slide 2 › Add more content › Layer 1 › Animation delay".
 *
 * @param tabs Tabs.
 * @param path Error path.
 */
function describePath(tabs: Bootstrap['tabs'], path: string): string {
	let items: LayoutItem[] = tabs.reduce<LayoutItem[]>((all, tab) => all.concat(tab.fields), []);
	let current: LayoutItem | undefined;
	const parts: string[] = [];
	splitPath(path).forEach((segment) => {
		if (typeof segment === 'number') {
			parts.push(sprintf('%s %d', (current && current.rowLabel) || __('Row', 'wc-basic-slider'), segment + 1));
			items = (current && current.children) || [];
			return;
		}
		current = items.find((item) => item.name === segment);
		parts.push(current && current.label ? current.label : segment);
	});
	return parts.join(' › ');
}

/** Status messages. */
function statusText(status: ResultRecord['status'] | 'unknown'): { title: string; detail: string; tone: string } {
	switch (status) {
		case 'success':
			return { title: __('Slider settings saved.', 'wc-basic-slider'), detail: '', tone: 'success' };
		case 'saved_with_errors':
			return { title: __('Slider settings were partly saved.', 'wc-basic-slider'), detail: __('The settings below were not saved; their previous values were kept.', 'wc-basic-slider'), tone: 'warning' };
		case 'rejected':
			return { title: __('Slider settings were not saved.', 'wc-basic-slider'), detail: __('Nothing in the slider settings was changed.', 'wc-basic-slider'), tone: 'error' };
		case 'persistence_failed':
			return {
				title: __('Saving slider settings failed part-way.', 'wc-basic-slider'),
				detail: __('Some changes may have been saved and others not. Reload the editor and review the settings before saving again.', 'wc-basic-slider'),
				tone: 'error',
			};
		case 'incomplete':
			return {
				title: __('The last save did not complete.', 'wc-basic-slider'),
				detail: __('It is unknown which slider settings were saved. Reload the editor and review the settings before saving again.', 'wc-basic-slider'),
				tone: 'error',
			};
		default:
			return {
				title: __('The result of the last save is unknown.', 'wc-basic-slider'),
				detail: __('It may already have been shown or may have expired. The settings below are what is currently stored.', 'wc-basic-slider'),
				tone: 'warning',
			};
	}
}

/**
 * Result notice.
 *
 * @param props         Props.
 * @param props.data    Bootstrap.
 * @param props.blocked Whether editing is blocked until reload.
 */
function ResultNotice({ data, blocked }: { data: Bootstrap; blocked: boolean }) {
	const { requested, record } = data.result;
	if (!requested && !record) {
		return null;
	}
	const text = statusText(record ? record.status : 'unknown');
	const isError = text.tone !== 'success';
	return (
		<div className={`notice notice-${text.tone} inline bsfw-result bsfw-result--${record ? record.status : 'unknown'}`} role={isError ? 'alert' : 'status'} tabIndex={-1}>
			<p>
				<strong>{text.title}</strong> {text.detail}
			</p>
			{record && record.errors.length ? (
				<ul className="bsfw-result__errors">
					{record.errors.map((error, i) => (
						<li key={i}>
							{error.field ? <strong>{describePath(data.tabs, error.field)}: </strong> : null}
							{errorMessage(error.code)}
						</li>
					))}
				</ul>
			) : null}
			{isError ? <p className="description">{__('The “Post updated” message above refers to the post itself, not to these settings.', 'wc-basic-slider')}</p> : null}
			{blocked ? (
				<p>
					<button type="button" className="button button-primary" onClick={() => window.location.reload()}>
						{__('Reload editor', 'wc-basic-slider')}
					</button>
				</p>
			) : null}
		</div>
	);
}

/** Dashicon (without the `dashicons-` prefix) shown for each tab in the sidebar and panel title. */
const TAB_ICONS: Record<string, string> = {
	settings: 'admin-generic',
	items: 'images-alt2',
	additional: 'admin-settings',
	responsive: 'smartphone',
};

/** Card of a tab: an optional heading item and the fields up to the next heading. */
interface CardGroup {
	heading: LayoutItem | null;
	items: LayoutItem[];
}

/**
 * Split layout items into cards: every heading starts a new card.
 *
 * @param items Layout items.
 */
function cardGroups(items: LayoutItem[]): CardGroup[] {
	const groups: CardGroup[] = [{ heading: null, items: [] }];
	items.forEach((item) => {
		if (item.heading) {
			groups.push({ heading: item, items: [] });
		} else {
			groups[groups.length - 1].items.push(item);
		}
	});
	return groups.filter((group) => group.heading || group.items.length);
}

/**
 * Fields of a tab as cards, with display conditions (a hidden heading hides its card; a card whose fields are
 * all hidden is not shown unless it is a notice without fields).
 *
 * @param props          Props.
 * @param props.tabId    Tab ID (for heading IDs).
 * @param props.items    Layout items.
 * @param props.data     Bootstrap.
 * @param props.fields   Current values.
 * @param props.ctx      Context.
 * @param props.onChange Change handler.
 */
function TabFields({ tabId, items, data, fields, ctx, onChange }: { tabId: string; items: LayoutItem[]; data: Bootstrap; fields: Fields; ctx: EditorContext; onChange: (name: string, value: Value) => void }) {
	return (
		<Fragment>
			{cardGroups(items).map((group, g) => {
				const shown = group.items.filter((item) => visible(item.showIf, fields));
				if ((group.heading && !visible(group.heading.showIf, fields)) || (group.items.length && !shown.length)) {
					return null;
				}
				const controls = shown.map((item) => {
					const name = item.name as string;
					return <FieldControl key={name} item={item} schema={data.schema[name]} value={fields[name]} path={name} ctx={ctx} onChange={(value) => onChange(name, value)} />;
				});
				if (!group.heading) {
					return (
						<div key={`g${g}`} className="bsfw-stack">
							{controls}
						</div>
					);
				}
				const titleId = `bsfw-card-${tabId}-${g}`;
				return (
					<section key={`g${g}`} className="bsfw-section" aria-labelledby={titleId}>
						<h3 className="bsfw-section__title" id={titleId}>
							{group.heading.heading}
						</h3>
						{group.heading.description ? <p className="bsfw-section__description">{group.heading.description}</p> : null}
						{controls.length ? <div className="bsfw-card">{controls}</div> : null}
					</section>
				);
			})}
		</Fragment>
	);
}

/**
 * The editor.
 *
 * @param props      Props.
 * @param props.data Bootstrap from PHP.
 */
export function App({ data }: { data: Bootstrap }) {
	const original = useMemo(() => fieldsFromServer(data.schema, data.state), [data]);
	const [fields, setFields] = useState<Fields>(() => fieldsFromServer(data.schema, data.state));
	const [images, setImages] = useState<Record<string, ImageInfo>>(data.images);
	const [tab, setTab] = useState(data.tabs[0].id);
	const tabRefs = useRef<Record<string, HTMLButtonElement | null>>({});
	const record = data.result.record;
	const blocked = !!record && (record.status === 'persistence_failed' || record.status === 'incomplete');
	const errors = useMemo(() => inlineErrors(data, record), [data, record]);
	const payload = useMemo(() => buildPayload(data.schema, original, fields, data.state.fingerprints, data.version), [data, original, fields]);

	// The result is read once; drop its request ID so a reload does not ask for it again.
	useEffect(() => {
		const url = new URL(window.location.href);
		if (url.searchParams.has('bsfw_save')) {
			url.searchParams.delete('bsfw_save');
			window.history.replaceState(window.history.state, '', url.toString());
		}
	}, []);

	// After a persistence failure or an interrupted save, nothing may be submitted until the editor is reloaded.
	useEffect(() => {
		if (!blocked) {
			return undefined;
		}
		const stop = (event: Event) => {
			if (event.target instanceof HTMLFormElement && event.target.id === 'post') {
				event.preventDefault();
				event.stopPropagation();
				const notice = document.querySelector<HTMLElement>('.bsfw-result');
				if (notice) {
					notice.focus();
				}
			}
		};
		document.addEventListener('submit', stop, true);
		return () => document.removeEventListener('submit', stop, true);
	}, [blocked]);

	const ctx: EditorContext = {
		errors,
		images,
		blocked,
		rememberImage: (id, info) => setImages((all) => ({ ...all, [id]: info })),
	};
	const tabErrors = (items: LayoutItem[]) => Object.keys(errors).filter((path) => items.some((item) => item.name === String(splitPath(path)[0]))).length;

	const onTabKey = (event: KeyboardEvent<HTMLButtonElement>, index: number) => {
		const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key as string];
		const target = step ? data.tabs[(index + step + data.tabs.length) % data.tabs.length] : event.key === 'Home' ? data.tabs[0] : event.key === 'End' ? data.tabs[data.tabs.length - 1] : null;
		if (target) {
			event.preventDefault();
			setTab(target.id);
			const button = tabRefs.current[target.id];
			if (button) {
				button.focus();
			}
		}
	};

	return (
		<div className="bsfw-editor__inner">
			<ResultNotice data={data} blocked={blocked} />
			<div className="bsfw-shell">
				<nav className="bsfw-sidebar">
					<p className="bsfw-brand">
						<strong>{__('Slider', 'wc-basic-slider')}</strong>
						{__('Settings', 'wc-basic-slider')}
					</p>
					<div className="bsfw-tabs" role="tablist" aria-orientation="vertical" aria-label={__('Slider settings', 'wc-basic-slider')}>
				{data.tabs.map((item, index) => {
					const count = tabErrors(item.fields);
					/* translators: %d: number of fields with errors on this tab. @preserve */
					const errorLabel = sprintf(_n('%d error', '%d errors', count, 'wc-basic-slider'), count);
					return (
						<button
							key={item.id}
							ref={(el) => {
								tabRefs.current[item.id] = el;
							}}
							type="button"
							role="tab"
							id={`bsfw-tab-${item.id}`}
							aria-selected={tab === item.id}
							aria-controls={`bsfw-panel-${item.id}`}
							tabIndex={tab === item.id ? 0 : -1}
							className={`bsfw-tab${tab === item.id ? ' is-active' : ''}`}
							onClick={() => setTab(item.id)}
							onKeyDown={(event) => onTabKey(event, index)}
						>
							<span className={`bsfw-tab__icon dashicons dashicons-${TAB_ICONS[item.id] || 'admin-generic'}`} aria-hidden="true" />
							<span className="bsfw-tab__label">{item.label}</span>
							{count ? <span className="bsfw-tab__errors">{errorLabel}</span> : null}
						</button>
					);
				})}
					</div>
				</nav>
				<fieldset className="bsfw-panels" disabled={blocked}>
					{data.tabs.map((item) => (
						<div key={item.id} role="tabpanel" id={`bsfw-panel-${item.id}`} aria-labelledby={`bsfw-tab-${item.id}`} hidden={tab !== item.id} className="bsfw-panel">
							<h2 className="bsfw-panel__title" id={`bsfw-panel-title-${item.id}`}>
								<span className={`bsfw-panel__icon dashicons dashicons-${TAB_ICONS[item.id] || 'admin-generic'}`} aria-hidden="true" />
								{item.label}
							</h2>
							<TabFields tabId={item.id} items={item.fields} data={data} fields={fields} ctx={ctx} onChange={(name, value) => setFields((all) => ({ ...all, [name]: value }))} />
						</div>
					))}
				</fieldset>
			</div>
			{blocked ? null : <input type="hidden" name={data.payloadName} value={JSON.stringify(payload)} />}
		</div>
	);
}
