/**
 * Entry point: mounts the slider editor into its meta box with the data PHP printed as inert JSON.
 */
import { createElement } from '@wordpress/element';
import * as element from '@wordpress/element';
import { App } from './components/App';
import type { Bootstrap } from './types';

/**
 * Read the editor data and mount the editor.
 */
function mount(): void {
	const root = document.getElementById('bsfw-slider-settings-root');
	const source = document.getElementById('bsfw-slider-settings-data');
	if (!root || !source) {
		return;
	}
	const data = JSON.parse(source.textContent || '{}') as Bootstrap;
	if (!data || !data.schema || !data.tabs) {
		return;
	}
	const node = <App data={data} />;
	if (typeof element.createRoot === 'function') {
		element.createRoot(root).render(node);
	} else {
		element.render(node, root);
	}
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', mount);
} else {
	mount();
}
