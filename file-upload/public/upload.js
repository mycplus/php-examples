const form = document.querySelector('form');
const bar = form.querySelector('progress');

form.addEventListener('submit', event => {
    event.preventDefault();
    const tooLarge = [...form.elements['files[]'].files].filter(file => file.size > Number(form.dataset.max));
    if (tooLarge.length > 0) {
        document.querySelector('#messages').textContent = 'Too large: ' + tooLarge.map(file => file.name).join(', ');
        return;
    }

    const request = new XMLHttpRequest();
    request.upload.addEventListener('progress', e => { bar.value = e.loaded / e.total; });
    request.addEventListener('load', () => {
        const page = new DOMParser().parseFromString(request.responseText, 'text/html');
        for (const id of ['#messages', '#files']) {
            const part = page.querySelector(id);
            if (part) document.querySelector(id).replaceWith(part);
        }
        bar.hidden = true;
        if (request.status < 400) form.reset();
    });
    bar.hidden = false;
    request.open('POST', location.href);
    request.send(new FormData(form));
});
