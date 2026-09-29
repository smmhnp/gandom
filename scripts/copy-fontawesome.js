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

// Also copy latest compiled app CSS to public/css/app.css for static fallback
const manifestPath = path.join(rootDir, 'public', 'build', 'manifest.json');
if (fs.existsSync(manifestPath)) {
    try {
        const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
        const cssEntry = manifest['resources/css/app.css']?.file;
        if (cssEntry) {
            const compiledCssPath = path.join(rootDir, 'public', 'build', cssEntry);
            const targetCssPath = path.join(rootDir, 'public', 'css', 'app.css');
            fs.mkdirSync(path.dirname(targetCssPath), { recursive: true });
            fs.copyFileSync(compiledCssPath, targetCssPath);
            console.log(`✓ Copied latest compiled CSS (${cssEntry}) to public/css/app.css`);
        }
    } catch (e) {
        // Silently ignore if manifest is unreadable
    }
}
