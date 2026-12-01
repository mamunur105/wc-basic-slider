/**
 * Type declarations for the WordPress script globals the editor uses (bundled as externals, not installed).
 */
declare module '@wordpress/element' {
	export {
		createElement,
		Fragment,
		useState,
		useEffect,
		useMemo,
		useRef,
		useCallback,
	} from 'react';
	export type { ReactNode, ChangeEvent, KeyboardEvent } from 'react';
	/** React 18 root (WordPress 6.2+). */
	export function createRoot(container: Element): { render(node: unknown): void };
	/** Legacy render (WordPress before 6.2). */
	export function render(node: unknown, container: Element): void;
}

declare module '@wordpress/i18n' {
	export function __(text: string, domain?: string): string;
	export function _n(single: string, plural: string, count: number, domain?: string): string;
	export function sprintf(format: string, ...args: Array<string | number>): string;
}

/** Selected attachment as returned by the media modal. */
interface WpMediaAttachment {
	id: number;
	url: string;
	alt?: string;
	title?: string;
	sizes?: Record<string, { url: string }>;
}

/** Minimal media frame API. */
interface WpMediaFrame {
	on(event: 'select', callback: () => void): void;
	open(): void;
	state(): { get(name: 'selection'): { first(): { toJSON(): WpMediaAttachment } } };
}

interface Window {
	wp?: {
		media?: (options: Record<string, unknown>) => WpMediaFrame;
	};
}
