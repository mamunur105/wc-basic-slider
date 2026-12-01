/**
 * Distribution builder (run after `vite build` and `make-pot`).
 *
 * NODE_ENV=package: copy the distributable files into dist/wc-basic-slider/.
 * NODE_ENV=zip:     the same, then dist/wc-basic-slider.<version>.zip (the folder is removed afterwards).
 */
const fs = require('fs-extra');
const path = require('path');
const archiver = require('archiver');

const root = __dirname;
const slug = 'wc-basic-slider';
const distDir = path.join(root, 'dist');
const target = path.join(distDir, slug);

// Shipped files and folders; everything else (src, tests, node_modules, configs, lockfiles) stays out.
const includes = ['assets', 'dist', 'languages', 'lib', 'templates', 'vendor', 'basic-slider.php', 'index.php', 'LICENSE.txt', 'readme.txt', 'uninstall.php'];

/**
 * Whether a path may be copied: no source maps, and never the package output itself.
 *
 * @param {string} source Absolute source path.
 * @return {boolean} Whether to copy it.
 */
function shouldCopy(source) {
	if (source.endsWith('.map')) {
		return false;
	}
	return !(source === target || source.startsWith(target + path.sep) || /^wc-basic-slider\..*\.zip$/.test(path.basename(source)));
}

/**
 * Plugin version from the main plugin file header.
 *
 * @return {string} Version.
 */
function pluginVersion() {
	const match = fs.readFileSync(path.join(root, 'basic-slider.php'), 'utf8').match(/^\s*\*\s*Version:\s*(\S+)/m);
	if (!match) {
		throw new Error('Version header not found in basic-slider.php');
	}
	return match[1];
}

/**
 * Copy the distributable files into dist/wc-basic-slider/.
 */
function copyPackage() {
	if (!fs.existsSync(path.join(distDir, '.vite', 'manifest.json'))) {
		throw new Error('dist/.vite/manifest.json is missing: run "bun run build" first.');
	}
	fs.removeSync(target);
	fs.ensureDirSync(target);
	includes.forEach((include) => {
		const source = path.join(root, include);
		if (!fs.existsSync(source)) {
			return;
		}
		if ('dist' === include) {
			// The package itself is written inside dist/, so copy the build output entry by entry.
			fs.readdirSync(source).map((name) => path.join(source, name)).filter(shouldCopy).forEach((entry) => {
				fs.copySync(entry, path.join(target, include, path.basename(entry)), { filter: shouldCopy });
			});
		} else {
			fs.copySync(source, path.join(target, include), { filter: shouldCopy });
		}
		console.log(`copied ${include}`);
	});
	console.log(`package: ${path.relative(root, target)}`);
}

/**
 * Zip dist/wc-basic-slider/ into dist/wc-basic-slider.<version>.zip, then remove the folder.
 *
 * @return {Promise<void>} Resolves when the archive is written.
 */
function zipPackage() {
	const file = path.join(distDir, `${slug}.${pluginVersion()}.zip`);
	return new Promise((resolve, reject) => {
		const output = fs.createWriteStream(file);
		const archive = archiver('zip', { zlib: { level: 9 } });
		output.on('close', () => {
			fs.removeSync(target);
			console.log(`zip: ${path.relative(root, file)} (${archive.pointer()} bytes)`);
			resolve();
		});
		archive.on('error', reject);
		archive.pipe(output);
		archive.directory(target, slug);
		archive.finalize();
	});
}

const mode = process.env.NODE_ENV;
if (mode !== 'package' && mode !== 'zip') {
	console.error('Set NODE_ENV to "package" or "zip".');
	process.exit(1);
}
copyPackage();
if (mode === 'zip') {
	zipPackage().catch((error) => {
		console.error(error);
		process.exit(1);
	});
}
