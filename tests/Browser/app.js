// What an application's bundle contains: Bootstrap on window, the vendor styles and the package script, which
// loads flatpickr and Quill by itself when a page needs them.
import 'bootstrap/dist/css/bootstrap.css';
import 'flatpickr/dist/flatpickr.css';
import 'quill/dist/quill.snow.css';
import '../../resources/scss/wire-bootstrap.scss';
import * as bootstrap from 'bootstrap';
import '../../resources/js/wire-bootstrap.js';

window.bootstrap = bootstrap;
