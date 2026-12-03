<?php
// Algoritmo de recomendação de eventos (sem acesso a banco ou sessão).
// Pontuação = 45% afinidade + 25% proximidade + 15% popularidade + 15% reputação do organizador.
// Cada critério vai de 0 a 1.

const PESO_AFINIDADE = 0.45;
const PESO_PROXIMIDADE = 0.25;
const PESO_POPULARIDADE = 0.15;
const PESO_REPUTACAO = 0.15;
const AVALIACOES_REFERENCIA = 5; // "k": quanto a média geral pesa para quem tem poucas notas
const MEDIA_PADRAO = 3;          // usada enquanto a plataforma não tem nenhuma nota

// $favoritas: [id_categoria => quantas vezes aparece nos favoritos]
// $eventos: linhas com data_hora, categorias ("1,3"), favoritos_outros,
//           notas_organizador, media_organizador, nota_media e favoritado
function recomendar_eventos(array $eventos, array $favoritas, ?float $media_geral, DateTime $agora)
{
    $total_favoritadas = array_sum($favoritas);
    $media_geral = $media_geral ?? MEDIA_PADRAO;
    $candidatos = [];

    foreach ($eventos as $evento) {
        if (new DateTime($evento['data_hora']) < $agora) {
            continue; // só eventos que ainda vão acontecer
        }
        $categorias = $evento['categorias'] ? explode(',', $evento['categorias']) : [];
        $evento['em_comum'] = array_intersect($categorias, array_keys($favoritas));
        if (count($evento['em_comum']) > 0) {
            $candidatos[] = $evento;
        }
    }

    // Popularidade é relativa ao candidato mais favoritado por outras pessoas
    $mais_favoritos = max(array_merge([0], array_column($candidatos, 'favoritos_outros')));
    $recomendados = [];

    foreach ($candidatos as $evento) {
        $afinidade = 0;
        foreach ($evento['em_comum'] as $id_categoria) {
            $afinidade += $favoritas[$id_categoria] / $total_favoritadas;
        }

        $dias = $agora->diff(new DateTime($evento['data_hora']))->days;
        $proximidade = 1 / (1 + $dias / 30);
        $popularidade = $mais_favoritos > 0 ? $evento['favoritos_outros'] / $mais_favoritos : 0;

        // Média ponderada: organizador sem notas fica com a média geral
        $n = (int) $evento['notas_organizador'];
        $reputacao = ($n * (float) $evento['media_organizador'] + AVALIACOES_REFERENCIA * $media_geral)
                   / ($n + AVALIACOES_REFERENCIA) / 5;

        $evento['pontuacao'] = PESO_AFINIDADE * $afinidade + PESO_PROXIMIDADE * $proximidade
                             + PESO_POPULARIDADE * $popularidade + PESO_REPUTACAO * $reputacao;
        $evento['favoritado'] = $evento['favoritado'] > 0;
        $evento['nota_media'] = $evento['nota_media'] === null ? null : round($evento['nota_media'], 1);
        unset($evento['categorias'], $evento['em_comum'], $evento['favoritos_outros'],
              $evento['notas_organizador'], $evento['media_organizador']);
        $recomendados[] = $evento;
    }

    $pontuacoes = array_column($recomendados, 'pontuacao');
    array_multisort($pontuacoes, SORT_DESC, $recomendados);
    return $recomendados;
}
