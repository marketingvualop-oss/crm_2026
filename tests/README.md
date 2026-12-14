# Local regression checks

Run npm install, then npm test from the repository root. Requires Node.js 20+ and the PHP-WASM package. Tests use synthetic fixtures, stubbed WordPress functions and jsdom; they never call a live CRM, WooCommerce or carrier API. These checks do not replace real WordPress/browser testing. Tests and npm dependencies are excluded from the installable ZIP.
