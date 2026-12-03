let comentarios = [];
let elementos_tela;
let tipo_conta = "";
const parametros = new URLSearchParams(window.location.search);
const id_evento = parametros.get("id");
document.addEventListener("DOMContentLoaded", () => {
    elementos_tela = document.getElementById("elementos_tela");
    const btn_voltar = document.getElementById("btn_voltar");
    const btn_topo = document.getElementById("btn_topo");
    const btn_comentario = document.getElementById("btn_comentario");
    if (!id_evento) {
        alert("Evento inválido.");
        voltar();
        return;
    }
    if (btn_voltar) {
        btn_voltar.addEventListener("click", (e) => {
            e.preventDefault();
            voltar();
        });
    }
    if (btn_topo) {
        btn_topo.addEventListener("click", () => {
            window.location.href = "#";
        });
    }
    if (btn_comentario) {
        btn_comentario.addEventListener("click", (e) =>{
            e.preventDefault();
            enviar();
        });
    }
    vizualizacao_comentario().then(carregar_comentarios);
});
async function vizualizacao_comentario() {
    try {
        const resposta = await fetch("../php/valida_sessao.php");
        const retorno = await resposta.json();
        tipo_conta = (retorno.data && retorno.data.tipo) || "";
    } catch (erro) {
    }
    ajustar_links_participante();
}
async function enviar() {
    const comentario = document.getElementById("new_comentario");
    const conteudo = comentario.value.trim();
    const nota = document.getElementById("new_nota").value;

    if (!conteudo) {
        alert("Por favor, escreva um comentário.");
        return;
    }
    const fd = new FormData();
    fd.append("texto", conteudo);
    fd.append("id_evento", id_evento);
    fd.append("nota", nota);

    try {
        const resposta = await fetch("../../crud_comentarios/php/comentario_new.php", {
            method: "POST",
            body: fd
        });
        const retorno = await resposta.json();
        if (retorno.status == "ok") {
            comentario.value = "";
            document.getElementById("new_nota").value = "";
            carregar_comentarios();
        } else {
            const mensagem = retorno.mensagem_retorno || retorno.mensagem || "Erro desconhecido do servidor.";
            alert("Erro ao inserir comentário: " + mensagem);
        }
    } catch (erro) {
        alert("Não foi possível enviar o comentário.");
    }
}
async function carregar_comentarios() {
    try {
        const resposta = await fetch(`../../crud_comentarios/php/comentario_get.php?id_evento=${id_evento}`);
        const retorno = await resposta.json();
        comentarios = retorno.status == "ok" ? (retorno.data || []) : [];
        mostrar_formulario(retorno.pode_comentar, retorno.motivo);
        renderizar_comentarios();
    } catch (erro) {
        elementos_tela.innerHTML = "<p>Não foi possível carregar os comentários.</p>";
    }
}

// Cinco estrelas, preenchidas conforme a nota
function estrelas(nota) {
    const n = Number(nota) || 0;
    if (!n) return "";
    return `<div class="comentario-estrelas" aria-label="Nota ${n} de 5">
        <span aria-hidden="true">${"★".repeat(n)}${"☆".repeat(5 - n)}</span> <small>${n}/5</small>
    </div>`;
}

function renderizar_comentarios() {
    elementos_tela.innerHTML = "";
    if (comentarios.length === 0) {
        elementos_tela.innerHTML = "<p>Ainda não há nenhum comentário.</p>";
        return;
    }
    comentarios.forEach(comentario => {
        elementos_tela.innerHTML += `
            <div class="comentario-card">
                <div class="comentario-meta">
                    <span class="comentario-user">${comentario.usuario}</span>
                    <span class="comentario-data">${comentario.data_criacao}</span>
                </div>
                ${comentario.editado_em ? '<em class="comentario-editado">-EDITADO-</em>' : ""}
                <p class="comentario-texto">${comentario.texto}</p>
                ${estrelas(comentario.nota)}
                ${comentario.meu ? `<div class="comentario-acoes">
                    <button type="button" class="btn-icone" title="Alterar" aria-label="Alterar" onclick="alterar_comentario(${comentario.id})">${icone("editar")}</button>
                    <button type="button" class="btn-icone" title="Excluir" aria-label="Excluir" onclick="excluir_comentario(${comentario.id})">${icone("excluir")}</button>
                </div>` : ""}
            </div>
        `;
    });
}
function alterar_comentario(id_comentario) {
    window.location.href = `alterar_comentario.html?id=${id_comentario}&id_evento=${id_evento}`;
}
async function excluir_comentario(id_comentario) {
    if (!confirm("Deseja excluir este comentário?")) {
        return;
    }
    try {
        const resposta = await fetch(`../../crud_comentarios/php/comentario_excluir.php?id_comentario=${id_comentario}`, {
            method: "DELETE"
        });
        const retorno = await resposta.json();

        if (retorno.status == "ok") {
            carregar_comentarios();
        } else {
            alert("Erro ao excluir comentário: " + retorno.mensagem_retorno);
        }
    } catch (erro) {
        alert("Não foi possível excluir o comentário.");
    }
}
// O formulário só aparece para quem ainda pode comentar
function mostrar_formulario(pode_comentar, motivo) {
    const composer = document.getElementById("composer");
    if (!composer) return;
    composer.hidden = !pode_comentar;
    const aviso = document.getElementById("aviso_comentario");
    aviso.textContent = pode_comentar ? "" : (motivo || "");
}

// Mostra o menu de quem está logado (participante ou organizador) e aponta o logo para o painel dele
function ajustar_links_participante() {
    const menu = document.getElementById("menu_" + tipo_conta);
    if (!menu) return;
    menu.hidden = false;
    document.getElementById("logo").href = menu.dataset.painel;
}
function voltar() {
    if (tipo_conta === "participante") {
        window.location.href = "../../crud_participante/home/eventos.html";
        return;
    }
    window.location.href = `../../crud_evento/home/index.html`;
    alert("Voltando para a página de eventos...");
}
async function deslogar() {
    const retorno = await fetch("../php/deslogar.php");
    const resposta = await retorno.json();

    console.log(resposta);

    if (resposta.status == "ok") {
        if (tipo_conta === "participante") {
            window.location.replace("../../crud_participante/home/MainMenu.html?v=2");
        } else {
            window.location.replace("../../crud_organizador/home/MainMenu.html?v=2");
        }
    }
};