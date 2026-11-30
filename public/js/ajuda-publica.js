const DURACAO_AJUDA_MS = 30_000;

document.querySelectorAll('.ajuda-interativa').forEach((ajuda) => {
    const fechar = ajuda.querySelector('.ajuda-fechar');
    const gatilho = ajuda.querySelector('summary');
    let temporizador = null;

    if (!fechar || !gatilho) {
        return;
    }

    fechar.addEventListener('click', () => {
        window.clearTimeout(temporizador);
        temporizador = null;
        ajuda.open = false;
        ajuda.classList.add('ajuda-fechada');
        gatilho.focus();
    });

    ajuda.addEventListener('mouseenter', () => {
        ajuda.classList.remove('ajuda-fechada');
    });

    ajuda.addEventListener('mouseleave', () => {
        ajuda.classList.remove('ajuda-fechada');
    });

    ajuda.addEventListener('toggle', () => {
        if (ajuda.open) {
            ajuda.classList.remove('ajuda-fechada');
            window.clearTimeout(temporizador);
            temporizador = window.setTimeout(() => {
                ajuda.open = false;
                ajuda.classList.add('ajuda-fechada');
                temporizador = null;
            }, DURACAO_AJUDA_MS);
        } else {
            window.clearTimeout(temporizador);
            temporizador = null;
        }
    });
});
