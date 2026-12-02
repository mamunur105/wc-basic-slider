/**
 * Image picker using the WordPress media library; previews come from PHP or from the media modal selection.
 */
import { createElement, Fragment } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import type { EditorContext } from '../context';

/** Props of ImageField. */
interface Props {
	id: string;
	label: string;
	value: string;
	describedBy: string;
	ctx: EditorContext;
	onChange: (value: string) => void;
}

/**
 * Image field: select, replace or remove (removal only unlinks; the attachment is never deleted).
 *
 * @param props Props.
 */
export function ImageField({ id, label, value, describedBy, ctx, onChange }: Props) {
	const info = value ? ctx.images[value] : undefined;
	/* translators: %s: attachment ID. @preserve */
	const restricted = sprintf(__('Image #%s (you cannot preview this image).', 'wc-basic-slider'), value);
	/* translators: %s: attachment ID. @preserve */
	const missing = sprintf(__('Image #%s no longer exists. It is kept until you remove or replace it.', 'wc-basic-slider'), value);

	const open = () => {
		const media = window.wp && window.wp.media;
		if (!media) {
			return;
		}
		const frame = media({
			title: label,
			library: { type: 'image' },
			button: { text: __('Use this image', 'wc-basic-slider') },
			multiple: false,
		});
		frame.on('select', () => {
			const attachment = frame.state().get('selection').first().toJSON();
			const sizes = attachment.sizes || {};
			const url = (sizes.medium || sizes.thumbnail || { url: attachment.url }).url;
			ctx.rememberImage(String(attachment.id), { status: 'ok', url, alt: attachment.alt || '', title: attachment.title || '' });
			onChange(String(attachment.id));
		});
		frame.open();
	};

	let preview = <span className="bsfw-image__placeholder dashicons dashicons-format-image" aria-hidden="true" />;
	if (value && info && info.status === 'ok') {
		preview = <img className="bsfw-image__preview" src={info.url} alt={info.alt || info.title || ''} />;
	} else if (value && info && info.status === 'restricted') {
		preview = <p className="bsfw-image__note">{restricted}</p>;
	} else if (value) {
		preview = (
			<p className="bsfw-image__note bsfw-warning">
				<span className="bsfw-warning__icon" aria-hidden="true">⚠ </span>
				{missing}
			</p>
		);
	}

	return (
		<div className="bsfw-image" id={id} role="group" aria-labelledby={`${id}-label`} aria-describedby={describedBy || undefined}>
			<div className={`bsfw-image__frame${value ? '' : ' is-empty'}`}>{preview}</div>
			<div className="bsfw-image__actions">
				{window.wp && window.wp.media ? (
					<button type="button" className="button button-secondary" onClick={open} disabled={ctx.blocked}>
						{value ? __('Replace image', 'wc-basic-slider') : __('Select image', 'wc-basic-slider')}
					</button>
				) : (
					<span>{__('The media library is not available.', 'wc-basic-slider')}</span>
				)}
				{value ? (
					<Fragment>
						{' '}
						<button type="button" className="button-link bsfw-link-danger" onClick={() => onChange('')} disabled={ctx.blocked}>
							{__('Remove image', 'wc-basic-slider')}
						</button>
					</Fragment>
				) : null}
			</div>
		</div>
	);
}
