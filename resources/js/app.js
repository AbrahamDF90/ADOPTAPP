import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// Validación rápida del lado cliente para los campos de foto.
window.validarFoto = function (input) {
    const f = input.files && input.files[0];
    const err = document.getElementById(input.id + '-error');

    if (!f) {
        if (err) err.textContent = '';
        return;
    }

    const ext = (f.name.split('.').pop() || '').toLowerCase();
    const okType = ['image/jpeg', 'image/png', 'image/webp'].includes(f.type);
    const okExt = ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
    const ok = (okType || (!f.type && okExt)) && f.size <= 2 * 1024 * 1024;

    if (!ok) {
        if (err) err.textContent = 'Subí una imagen JPG, PNG o WebP de hasta 2 MB.';
        input.value = '';
    } else if (err) {
        err.textContent = '';
    }
};
