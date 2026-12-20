

import 'bootstrap';
import * as bootstrap from 'bootstrap';

document.querySelectorAll('[data-bs-show-on-load]').forEach((modalElement) => {
    bootstrap.Modal.getOrCreateInstance(modalElement).show();
});
