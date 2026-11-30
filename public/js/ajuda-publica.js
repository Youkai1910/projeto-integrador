document.querySelectorAll('.ajuda-interativa').forEach((ajuda) => {
    const fechar = ajuda.querySelector('.ajuda-fechar');
    const gatilho = ajuda.querySelector('summary');

    if (!fechar || !gatilho) {
        return;
    }

    fechar.addEventListener('click', () => {
        ajuda.open = false;
        ajuda.classList.add('ajuda-fechada');
        gatilho.focus();
    });

    ajuda.addEventListener('mouseleave', () => {
        ajuda.classList.remove('ajuda-fechada');
    });

    ajuda.addEventListener('toggle', () => {
        if (ajuda.open) {
            ajuda.classList.remove('ajuda-fechada');
        }
    });
});
