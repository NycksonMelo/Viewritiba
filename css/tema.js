// Tema claro/escuro. Carregado no <head> para aplicar antes de a página aparecer.
(function () {
    var CHAVE = 'viewritiba-tema';
    var raiz = document.documentElement;
    var salvo = null;
    try { salvo = localStorage.getItem(CHAVE); } catch (e) {}
    // O claro continua sendo o padrão
    raiz.dataset.theme = salvo === 'escuro' ? 'escuro' : 'claro';

    document.addEventListener('DOMContentLoaded', function () {
        var botao = document.createElement('button');
        botao.type = 'button';
        botao.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:9999;width:46px;height:46px;' +
            'padding:0;margin:0;border:0;border-radius:50%;background:#ff7a59;color:#fff;' +
            'font-size:22px;line-height:46px;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.35)';

        function atualizar() {
            var escuro = raiz.dataset.theme === 'escuro';
            var texto = escuro ? 'Usar tema claro' : 'Usar tema escuro';
            botao.textContent = escuro ? '☀' : '☾';
            botao.title = texto;
            botao.setAttribute('aria-label', texto);
            raiz.style.colorScheme = escuro ? 'dark' : 'light';
        }

        botao.addEventListener('click', function () {
            raiz.dataset.theme = raiz.dataset.theme === 'escuro' ? 'claro' : 'escuro';
            try { localStorage.setItem(CHAVE, raiz.dataset.theme); } catch (e) {}
            atualizar();
        });

        atualizar();
        document.body.appendChild(botao);
    });
})();
