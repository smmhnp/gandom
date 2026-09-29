import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

const faNodeModules = path.join(rootDir, 'node_modules', '@fortawesome', 'fontawesome-free');
const publicVendorCss = path.join(rootDir, 'public', 'vendor', 'fontawesome', 'css');
const publicVendorFonts = path.join(rootDir, 'public', 'vendor', 'fontawesome', 'webfonts');
const publicFonts = path.join(rootDir, 'public', 'webfonts');

if (fs.existsSync(faNodeModules)) {
    fs.mkdirSync(publicVendorCss, { recursive: true });
    fs.mkdirSync(publicVendorFonts, { recursive: true });
    fs.mkdirSync(publicFonts, { recursive: true });

    fs.cpSync(path.join(faNodeModules, 'css'), publicVendorCss, { recursive: true });
    fs.cpSync(path.join(faNodeModules, 'webfonts'), publicVendorFonts, { recursive: true });
    fs.cpSync(path.join(faNodeModules, 'webfonts'), publicFonts, { recursive: true });

    console.log('✓ Font Awesome 7 assets successfully copied to public/vendor/fontawesome and public/webfonts');
} else {
    console.warn('⚠ @fortawesome/fontawesome-free not found in node_modules');
}
