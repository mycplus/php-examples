const form = document.querySelector('form');
const bar = form.querySelector('progress');
const show = text => { document.querySelector('#messages').textContent = text; };

form.addEventListener('submit', event => {
    event.preventDefault();
    const tooLarge = [...form.elements['files[]'].files].filter(file => file.size > Number(form.dataset.max));
    if (tooLarge.length > 0) {
        show('Too large: ' + tooLarge.map(file => file.name).join(', '));
        return;
    }

    const request = new XMLHttpRequest();
    request.upload.addEventListener('progress', e => { bar.value = e.loaded / e.total; });
    request.addEventListener('load', () => {
        const page = new DOMParser().parseFromString(request.responseText, 'text/html');
        if (page.querySelector('#messages')) {
            for (const id of ['#messages', '#files']) {
                document.querySelector(id).replaceWith(page.querySelector(id));
            }
        } else {
            show(`The server refused the upload (status ${request.status}).`);
        }
        if (request.status < 400) form.reset();
    });
    request.addEventListener('error', () => show('The connection broke off. The files may be too large.'));
    request.addEventListener('loadend', () => { bar.hidden = true; });
    bar.hidden = false;
    request.open('POST', location.href);
    request.send(new FormData(form));
});
