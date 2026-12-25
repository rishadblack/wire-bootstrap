// Managed by `php artisan wire-bootstrap:install`: running the command again
// regenerates this file. Put your own code in your app script instead.
import * as bootstrap from 'bootstrap';

// Bootstrap's ESM build does not expose itself globally; the wire-* packages
// and data-bs-* attributes need window.bootstrap.
window.bootstrap = bootstrap;

// Loads the date picker and the editor by itself when a page has a field that needs them.
import '../../vendor/rishadblack/wire-bootstrap/resources/js/wire-bootstrap.js';
__WB_SIBLING_IMPORTS__
