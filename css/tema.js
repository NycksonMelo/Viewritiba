// Tema claro/escuro. Carregado no <head> para aplicar antes de a página aparecer.
(function () {
    var CHAVE = 'viewritiba-tema';
    var raiz = document.documentElement;
    var salvo = null;
    try { salvo = localStorage.getItem(CHAVE); } catch (e) {}
    // O claro continua sendo o padrão
    raiz.dataset.theme = salvo === 'escuro' ? 'escuro' : 'claro';

    // Interruptor em cápsula: o pino desliza e o ícone aparece no lado livre
    var SVG = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" ' +
        'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    var SOL = SVG + '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4' +
        'M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg>';
    var LUA = SVG + '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';

    var CSS =
        // mesmas cores dos botões do menu, inclusive ao passar o mouse
        '#tema-chave{all:unset;box-sizing:border-box;position:relative;flex:none;width:68px;height:36px;' +
        'border-radius:999px;cursor:pointer;background:rgba(255,255,255,.08);color:#fff;' +
        'border:1px solid rgba(255,255,255,.16);margin-left:32px;transition:background .2s,border-color .2s}' +
        '#tema-chave.sobre-claro{color:#27272a;background:rgba(0,0,0,.03);border-color:rgba(0,0,0,.16)}' +
        '#tema-chave:hover{background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.2)}' +
        '#tema-chave.sobre-claro:hover{background:rgba(0,0,0,.07);border-color:rgba(0,0,0,.2)}' +
        '#tema-chave .pino{position:absolute;top:3px;left:3px;width:28px;height:28px;border-radius:50%;' +
        'background:currentColor;opacity:.9;transition:transform .3s}' +
        '#tema-chave svg{position:absolute;top:9px;width:16px;height:16px;transition:opacity .3s}' +
        // lua à direita no claro; sol à esquerda no escuro
        '#tema-chave svg:first-child{left:9px;opacity:0}' +
        '#tema-chave svg:last-child{right:9px}' +
        '#tema-chave[aria-checked="true"] .pino{transform:translateX(32px)}' +
        '#tema-chave[aria-checked="true"] svg:first-child{opacity:1}' +
        '#tema-chave[aria-checked="true"] svg:last-child{opacity:0}' +
        '#tema-chave:focus-visible{outline:3px solid #ff7a59;outline-offset:2px}' +
        // página sem cabeçalho
        '#tema-chave.solto{margin:0;position:fixed;top:14px;right:18px;z-index:9999}' +
        // o logo fica à esquerda e o restante (menu + botão) à direita
        '.tema-linha{display:flex!important;align-items:center;gap:12px}' +
        '.tema-linha>:first-child{margin-right:auto!important}' +
        '@media (prefers-reduced-motion:reduce){#tema-chave *{transition:none}}';

    document.addEventListener('DOMContentLoaded', function () {
        var estilo = document.createElement('style');
        estilo.textContent = CSS;
        document.head.appendChild(estilo);

        var botao = document.createElement('button');
        botao.type = 'button';
        botao.id = 'tema-chave';
        botao.setAttribute('role', 'switch');
        botao.setAttribute('aria-label', 'Tema escuro');
        botao.innerHTML = SOL + '<span class="pino"></span>' + LUA;

        function atualizar() {
            var escuro = raiz.dataset.theme === 'escuro';
            botao.setAttribute('aria-checked', String(escuro));
            botao.title = escuro ? 'Usar tema claro' : 'Usar tema escuro';
            raiz.style.colorScheme = escuro ? 'dark' : 'light';
            contrastar();
        }

        // Escolhe pino e ícones claros ou escuros conforme o fundo do cabeçalho
        function contrastar() {
            var claro = !escuroAtras(botao.parentElement);
            botao.classList.toggle('sobre-claro', claro);
        }
        function escuroAtras(el) {
            for (; el; el = el.parentElement) {
                var c = getComputedStyle(el).backgroundColor.match(/[\d.]+/g);
                if (c && (c.length < 4 || +c[3] > 0.5)) {
                    return 0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2] < 140;
                }
            }
            return raiz.dataset.theme === 'escuro';
        }

        botao.addEventListener('click', function () {
            raiz.dataset.theme = raiz.dataset.theme === 'escuro' ? 'claro' : 'escuro';
            try { localStorage.setItem(CHAVE, raiz.dataset.theme); } catch (e) {}
            atualizar();
        });

        var cabecalho = document.querySelector('.page-header, .site-header, header');
        if (cabecalho) {
            // linha interna do cabeçalho (quando há uma única caixa envolvendo o conteúdo)
            var linha = cabecalho.children.length === 1 && cabecalho.firstElementChild.tagName === 'DIV'
                ? cabecalho.firstElementChild : cabecalho;
            linha.classList.add('tema-linha');
            linha.appendChild(botao);
        } else {
            botao.classList.add('solto');
            document.body.appendChild(botao);
        }
        atualizar();
        window.addEventListener('load', contrastar);
    });
})();
