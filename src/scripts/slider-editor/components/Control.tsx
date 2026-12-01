/**
 * Field controls and repeaters, rendered from the layout and the schema.
 */
import { createElement, Fragment } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { controlId } from '../context';
import type { EditorContext } from '../context';
import { duplicateRow, formatMismatch, moveRow, moveToParent, newRow, removeRow, replaceRow } from '../model';
import type { FieldSchema, LayoutItem, Row, ShowIf, Value } from '../types';
import { ImageField } from './ImageField';

/**
 * Whether a display condition passes against sibling values.
 *
 * @param showIf   Condition.
 * @param siblings Values of the same level.
 */
export function visible(showIf: ShowIf | undefined, siblings: Record<string, Value>): boolean {
	if (!showIf) {
		return true;
	}
	const equal = siblings[showIf.field] === showIf.value;
	return showIf.compare === '!=' ? !equal : equal;
}

/** Props of FieldControl. */
interface ControlProps {
	item: LayoutItem;
	schema: FieldSchema;
	value: Value;
	path: string;
	ctx: EditorContext;
	onChange: (value: Value) => void;
	moveTargets?: Array<{ key: string; label: string }>;
	onMoveTo?: (rowKey: string, toKey: string) => void;
}

/**
 * Messages shown under a control: help, format hint, saved errors.
 *
 * @param props Props.
 * @param props.id     Control id.
 * @param props.help   Help text.
 * @param props.hint   Format warning.
 * @param props.errors Error messages.
 */
function Notes({ id, help, hint, errors }: { id: string; help?: string; hint?: string; errors: string[] }) {
	return (
		<Fragment>
			{help ? (
				<p className="description" id={`${id}-help`}>
					{help}
				</p>
			) : null}
			{hint ? (
				<p className="bsfw-warning" id={`${id}-hint`}>
					<span aria-hidden="true">⚠ </span>
					{hint}
				</p>
			) : null}
			{errors.length ? (
				<div className="bsfw-error" id={`${id}-error`}>
					{errors.map((message, i) => (
						<p key={i}>
							<strong>{__('Error:', 'wc-basic-slider')}</strong> {message}
						</p>
					))}
				</div>
			) : null}
		</Fragment>
	);
}

/**
 * One field.
 *
 * @param props Props.
 */
export function FieldControl(props: ControlProps) {
	const { item, schema, value, path, ctx, onChange } = props;
	const id = controlId(path);
	const errors = ctx.errors[path] || [];
	const hint = formatMismatch(schema, value)
		? __('This format will be rejected when saving; the saved value would be kept.', 'wc-basic-slider')
		: '';
	const describedBy = [item.help ? `${id}-help` : '', hint ? `${id}-hint` : '', errors.length ? `${id}-error` : ''].filter(Boolean).join(' ');
	const invalid = errors.length > 0 || !!hint;
	const label = item.label || item.name || '';

	if (schema.type === 'complex') {
		return <Repeater {...props} rows={value as Row[]} />;
	}

	if (schema.type === 'checkbox') {
		return (
			<div className={`bsfw-field bsfw-field--checkbox${errors.length ? ' has-error' : ''}`}>
				<label htmlFor={id}>
					<input id={id} type="checkbox" checked={value === true} onChange={(e) => onChange(e.target.checked)} aria-describedby={describedBy || undefined} aria-invalid={invalid || undefined} />{' '}
					{label}
				</label>
				<Notes id={id} help={item.help} errors={errors} />
			</div>
		);
	}

	if (schema.type === 'select' && item.optionImages) {
		return (
			<fieldset className={`bsfw-field bsfw-field--choices${errors.length ? ' has-error' : ''}`} aria-describedby={describedBy || undefined}>
				<legend className="bsfw-label">{label}</legend>
				<div className="bsfw-choices">
					{(schema.options || []).map((option) => (
						<label key={option.value} className={`bsfw-choice${value === option.value ? ' is-selected' : ''}`}>
							<input type="radio" name={id} value={option.value} checked={value === option.value} onChange={() => onChange(option.value)} />
							<img src={item.optionImages && item.optionImages[option.value]} alt="" />
							<span>{option.label}</span>
						</label>
					))}
				</div>
				<Notes id={id} help={item.help} errors={errors} />
			</fieldset>
		);
	}

	let control;
	if (schema.type === 'select') {
		const options = schema.options || [];
		const unavailable = value !== '' && !options.some((option) => option.value === value);
		/* translators: %s: slug of a product category that is no longer available. @preserve */
		const unavailableLabel = sprintf(__('%s (unavailable)', 'wc-basic-slider'), value as string);
		control = (
			<Fragment>
				<select id={id} value={value as string} onChange={(e) => onChange(e.target.value)} aria-describedby={[describedBy, unavailable ? `${id}-unavailable` : ''].filter(Boolean).join(' ') || undefined} aria-invalid={invalid || undefined}>
					{unavailable ? <option value={value as string}>{unavailableLabel}</option> : null}
					{options.map((option) => (
						<option key={option.value} value={option.value}>
							{option.label}
						</option>
					))}
				</select>
				{unavailable ? (
					<p className="bsfw-warning" id={`${id}-unavailable`}>
						<span aria-hidden="true">⚠ </span>
						{__('This category is currently unavailable (deleted or without products). It is kept until you choose another one.', 'wc-basic-slider')}
					</p>
				) : null}
			</Fragment>
		);
	} else if (schema.type === 'image') {
		control = <ImageField id={id} label={label} value={value as string} describedBy={describedBy} ctx={ctx} onChange={onChange} />;
	} else if (schema.type === 'textarea') {
		control = <textarea id={id} className="large-text" rows={3} value={value as string} onChange={(e) => onChange(e.target.value)} aria-describedby={describedBy || undefined} aria-invalid={invalid || undefined} />;
	} else {
		control = <input id={id} type="text" className="regular-text" value={value as string} onChange={(e) => onChange(e.target.value)} aria-describedby={describedBy || undefined} aria-invalid={invalid || undefined} />;
	}

	return (
		<div className={`bsfw-field${errors.length ? ' has-error' : ''}`}>
			{schema.type === 'image' ? (
				<span className="bsfw-label" id={`${id}-label`}>
					{label}
				</span>
			) : (
				<label className="bsfw-label" htmlFor={id}>
					{label}
				</label>
			)}
			{control}
			<Notes id={id} help={item.help} hint={hint} errors={errors} />
		</div>
	);
}

/** Props of Repeater. */
interface RepeaterProps extends ControlProps {
	rows: Row[];
}

/**
 * A repeater: add, edit, reorder, duplicate (as a new row) and remove rows; nested rows can move to another parent.
 *
 * @param props Props.
 */
function Repeater({ item, schema, rows, path, ctx, onChange, moveTargets, onMoveTo }: RepeaterProps) {
	const rowLabel = item.rowLabel || __('Row', 'wc-basic-slider');
	const children = item.children || [];
	const errors = ctx.errors[path] || [];
	const id = controlId(path);
	/* translators: %s: type of row to add, e.g. "Slide". @preserve */
	const addLabel = sprintf(__('Add %s', 'wc-basic-slider'), rowLabel);

	return (
		<fieldset className={`bsfw-repeater${errors.length ? ' has-error' : ''}`} id={id} aria-describedby={errors.length ? `${id}-error` : undefined}>
			<legend className="bsfw-label">{item.label}</legend>
			<Notes id={id} errors={errors} />
			{rows.length === 0 ? <p className="bsfw-repeater__empty">{__('No items yet.', 'wc-basic-slider')}</p> : null}
			<ol className="bsfw-repeater__rows">
				{rows.map((row, index) => {
					const title = sprintf('%s %d', rowLabel, index + 1);
					/* translators: %s: row title, e.g. "Slide 2". @preserve */
					const moveUpLabel = sprintf(__('Move %s up', 'wc-basic-slider'), title);
					/* translators: %s: row title, e.g. "Slide 2". @preserve */
					const moveDownLabel = sprintf(__('Move %s down', 'wc-basic-slider'), title);
					/* translators: %s: row title, e.g. "Layer 2". @preserve */
					const moveToLabel = sprintf(__('Move %s to', 'wc-basic-slider'), title);
					/* translators: %s: row title, e.g. "Slide 2". @preserve */
					const removeLabel = sprintf(__('Remove %s', 'wc-basic-slider'), title);
					const rowPath = `${path}.${index}`;
					const update = (child: string, value: Value) => onChange(replaceRow(rows, { ...row, values: { ...row.values, [child]: value } }));
					const nestedTargets = rows.filter((other) => other.key !== row.key).map((other) => ({ key: other.key, label: sprintf('%s %d', rowLabel, rows.indexOf(other) + 1) }));
					return (
						<li key={row.key} className="bsfw-row" aria-label={title}>
							<div className="bsfw-row__header">
								<strong className="bsfw-row__title">{title}</strong>
								<span className="bsfw-row__badge">{row.source === null ? __('new', 'wc-basic-slider') : ''}</span>
								<span className="bsfw-row__actions">
									<button type="button" className="button button-small" onClick={() => onChange(moveRow(rows, row.key, -1))} disabled={ctx.blocked || index === 0} aria-label={moveUpLabel}>
										↑
									</button>
									<button type="button" className="button button-small" onClick={() => onChange(moveRow(rows, row.key, 1))} disabled={ctx.blocked || index === rows.length - 1} aria-label={moveDownLabel}>
										↓
									</button>
									<button type="button" className="button button-small" onClick={() => onChange(duplicateRow(rows, row.key))} disabled={ctx.blocked}>
										{__('Duplicate', 'wc-basic-slider')}
									</button>
									{moveTargets && onMoveTo && moveTargets.length ? (
										<select
											className="bsfw-row__move"
											value=""
											disabled={ctx.blocked}
											aria-label={moveToLabel}
											onChange={(e) => e.target.value && onMoveTo(row.key, e.target.value)}
										>
											<option value="">{__('Move to…', 'wc-basic-slider')}</option>
											{moveTargets.map((target) => (
												<option key={target.key} value={target.key}>
													{target.label}
												</option>
											))}
										</select>
									) : null}
									<button type="button" className="button button-small button-link-delete" onClick={() => onChange(removeRow(rows, row.key))} disabled={ctx.blocked}>
										{removeLabel}
									</button>
								</span>
							</div>
							<div className="bsfw-row__body">
								{children.map((child) => {
									const name = child.name as string;
									const childSchema = (schema.fields || {})[name];
									if (!childSchema || !visible(child.showIf, row.values)) {
										return null;
									}
									return (
										<FieldControl
											key={name}
											item={child}
											schema={childSchema}
											value={row.values[name]}
											path={`${rowPath}.${name}`}
											ctx={ctx}
											onChange={(value) => update(name, value)}
											moveTargets={childSchema.type === 'complex' ? nestedTargets : undefined}
											onMoveTo={childSchema.type === 'complex' ? (nestedKey, toKey) => onChange(moveToParent(rows, name, row.key, nestedKey, toKey)) : undefined}
										/>
									);
								})}
							</div>
						</li>
					);
				})}
			</ol>
			<button type="button" className="button" onClick={() => onChange([...rows, newRow(schema)])} disabled={ctx.blocked}>
				{addLabel}
			</button>
		</fieldset>
	);
}
