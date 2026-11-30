const DURACAO_AJUDA_MS = 30_000;

document.querySelectorAll('.ajuda-interativa').forEach((ajuda) => {
    const detalhes = ajuda.querySelector('details');
    const fechar = ajuda.querySelector('.ajuda-fechar');
    const gatilho = ajuda.querySelector('summary');
    let temporizador = null;

    if (!detalhes || !fechar || !gatilho) {
        return;
    }

    const fecharAjuda = (devolverFoco = false) => {
        window.clearTimeout(temporizador);
        temporizador = null;
        detalhes.open = false;
        ajuda.classList.add('ajuda-fechada');
        if (devolverFoco) {
            gatilho.focus();
        }
    };

    fechar.addEventListener('click', () => {
        fecharAjuda(true);
    });

    document.addEventListener('click', (evento) => {
        if (evento.target instanceof Node && !ajuda.contains(evento.target) && detalhes.open) {
            fecharAjuda();
        }
    });

    ajuda.addEventListener('mouseenter', () => {
        ajuda.classList.remove('ajuda-fechada');
    });

    ajuda.addEventListener('mouseleave', () => {
        ajuda.classList.remove('ajuda-fechada');
    });

    detalhes.addEventListener('toggle', () => {
        if (detalhes.open) {
            ajuda.classList.remove('ajuda-fechada');
            window.clearTimeout(temporizador);
            temporizador = window.setTimeout(() => {
                fecharAjuda();
            }, DURACAO_AJUDA_MS);
        } else {
            window.clearTimeout(temporizador);
            temporizador = null;
            ajuda.classList.add('ajuda-fechada');
        }
    });
});
