// What an application's bundle contains: Bootstrap on window, the vendor styles and the package script.
import 'bootstrap/dist/css/bootstrap.css';
import 'flatpickr/dist/flatpickr.css';
import 'quill/dist/quill.snow.css';
import * as bootstrap from 'bootstrap';
import flatpickr from 'flatpickr';
import Quill from 'quill';
import '../../resources/js/wire-bootstrap.js';

window.bootstrap = bootstrap;
window.flatpickr = flatpickr;
window.Quill = Quill;
