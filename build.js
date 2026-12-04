/**
 * Distribution builder (run after `vite build` and `make-pot`).
 *
 * The compiled assets live in assets/build/ (Vite output); dist/ is only the packaging area and is emptied first.
 * NODE_ENV=package: copy the distributable files into dist/wc-basic-slider/.
 * NODE_ENV=zip:     the same, then dist/wc-basic-slider.<version>.zip; the staging folder is removed, so the ZIP
 *                   is the only file left in dist/.
 */
const fs = require('fs-extra');
const path = require('path');
const archiver = require('archiver');

const root = __dirname;
const slug = 'wc-basic-slider';
const distDir = path.join(root, 'dist');
const target = path.join(distDir, slug);

// Shipped files and folders; everything else (src, tests, node_modules, configs, lockfiles) stays out.
const includes = ['assets', 'languages', 'lib', 'templates', 'vendor', 'basic-slider.php', 'composer.json', 'index.php', 'LICENSE.txt', 'readme.txt', 'uninstall.php'];

/**
 * Whether a path may be copied: no source maps.
 *
 * @param {string} source Absolute source path.
 * @return {boolean} Whether to copy it.
 */
function shouldCopy(source) {
	return !source.endsWith('.map');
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
 * Empty dist/, then copy the distributable files into dist/wc-basic-slider/.
 */
function copyPackage() {
	if (!fs.existsSync(path.join(root, 'assets', 'build', '.vite', 'manifest.json'))) {
		throw new Error('assets/build/.vite/manifest.json is missing: run "bun run build" first.');
	}
	fs.emptyDirSync(distDir);
	fs.ensureDirSync(target);
	includes.forEach((include) => {
		const source = path.join(root, include);
		if (!fs.existsSync(source)) {
			return;
		}
		fs.copySync(source, path.join(target, include), { filter: shouldCopy });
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
