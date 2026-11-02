const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const rootDir = path.resolve(__dirname, '..');
const pluginVue = path.join(rootDir, 'node_modules', '@vitejs', 'plugin-vue');

if (!fs.existsSync(pluginVue)) {
    console.log('⚡ @vitejs/plugin-vue not found in node_modules, installing dependencies...');
    try {
        execSync('npm install', { cwd: rootDir, stdio: 'inherit' });
        console.log('✓ Dependencies successfully installed.');
    } catch (err) {
        console.error('Failed to run npm install:', err.message);
    }
}
