/**
 * Shared editor context: schema lookups, inline errors and image previews.
 */
import type { ImageInfo } from './types';

/** Data every control may need. */
export interface EditorContext {
	/** Inline error messages by field path (`name` or `list.0.child`). */
	errors: Record<string, string[]>;
	/** Image previews by attachment ID. */
	images: Record<string, ImageInfo>;
	/** Remember the preview of a newly selected image. */
	rememberImage: (id: string, info: ImageInfo) => void;
	/** Whether editing is blocked until reload. */
	blocked: boolean;
}

/**
 * DOM id for a field path.
 *
 * @param path Field path.
 */
export function controlId(path: string): string {
	return `bsfw-f-${path.replace(/[^a-zA-Z0-9_-]/g, '-')}`;
}
