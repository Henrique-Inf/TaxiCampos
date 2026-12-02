<?php
/*
 * Mudanças nos dados que rodam sozinhas, uma única vez, na primeira visita
 * depois de publicadas. Cada uma deixa uma marca na tabela configuracoes
 * ("migracao:<nome>") e nunca roda de novo.
 */

declare(strict_types=1);

const TAXI_TELEFONE_EXEMPLO = '(12) 98820-1858';

function taxi_rodar_migracoes(PDO $pdo): void
{
    taxi_migracao($pdo, 'taxistas-exemplo-2026-12', 'taxi_migracao_taxistas_exemplo');
    taxi_migracao($pdo, 'tira-exemplos-e-robson-2026-12', 'taxi_migracao_tira_exemplos_e_robson');
    taxi_migracao($pdo, 'foto-robson-2026-12', 'taxi_migracao_foto_robson');
    taxi_migracao($pdo, 'andre-torquato-2026-12', fn(PDO $pdo) => taxi_adicionar_taxista(
        $pdo, 'elite', 'André Torquato', 'Gol branco', '(12) 99642-5403', 'fotos/andre-torquato.jpg'));
    taxi_migracao($pdo, 'octacilio-taxi-2026-12', fn(PDO $pdo) => taxi_adicionar_taxista(
        $pdo, 'elite', 'Octacilio Táxi', 'Duster branca', '(12) 99758-0035', 'fotos/octacilio-taxi.jpg'));
    taxi_migracao($pdo, 'caio-lucio-2026-12', fn(PDO $pdo) => taxi_adicionar_taxista(
        $pdo, 'jaguaribe', 'Caio Lúcio', 'Spin cinza chumbo, 7 lugares', '(12) 99766-7846'));
    taxi_migracao($pdo, 'caio-lucio-foto-2026-12', fn(PDO $pdo) => taxi_adicionar_taxista(
        $pdo, 'jaguaribe', 'Caio Lúcio', 'Spin cinza chumbo, 7 lugares', '(12) 99766-7846', 'fotos/caio-lucio.jpg'));
}

function taxi_migracao(PDO $pdo, string $nome, callable $fazer): void
{
    $chave = 'migracao:' . $nome;
    $st = $pdo->prepare('SELECT 1 FROM configuracoes WHERE chave = ?');
    $st->execute([$chave]);
    if ($st->fetchColumn()) {
        return; // já rodou
    }
    $pdo->beginTransaction();
    try {
        // a marca entra primeiro: se duas visitas chegarem juntas, só uma passa daqui
        $pdo->prepare('INSERT INTO configuracoes (chave, valor) VALUES (?, ?)')->execute([$chave, '{}']);
        $info = $fazer($pdo);
        $pdo->prepare('UPDATE configuracoes SET valor = ? WHERE chave = ?')
            ->execute([json_encode($info, JSON_UNESCAPED_UNICODE), $chave]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        if (!($e instanceof PDOException && $e->getCode() === '23000')) { // 23000 = outra visita já rodou
            error_log("TaxiCampos migração $nome: " . $e->getMessage());
        }
    }
}

/*
 * Troca os taxistas por exemplos: "Taxista 1" a "Taxista 5" em cada ponto,
 * todos com o telefone do dono do site. Os taxistas de verdade NÃO são
 * apagados: ficam escondidos (ativo = 0) e os ids deles vão na marca da
 * migração, para poder trazê-los de volta depois.
 */
function taxi_migracao_taxistas_exemplo(PDO $pdo): array
{
    $escondidos = array_map('intval', $pdo->query('SELECT id FROM taxistas WHERE ativo = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $pdo->exec('UPDATE taxistas SET ativo = 0 WHERE ativo = 1');

    $criados = [];
    $inserir = $pdo->prepare('INSERT INTO taxistas (ponto_id, nome, carro, telefone, whatsapp, foto, ordem, ativo)
                              VALUES (?, ?, \'\', ?, \'\', \'\', ?, 1)');
    foreach ($pdo->query('SELECT id FROM pontos WHERE ativo = 1 ORDER BY ordem, id')->fetchAll(PDO::FETCH_COLUMN) as $pontoId) {
        for ($n = 1; $n <= 5; $n++) {
            $inserir->execute([(int)$pontoId, "Taxista $n", TAXI_TELEFONE_EXEMPLO, $n]);
            $criados[] = (int)$pdo->lastInsertId();
        }
    }
    return ['escondidos' => $escondidos, 'criados' => $criados, 'em' => date('c')];
}

/*
 * Tira os taxistas de exemplo (e os toques de teste deles no contador)
 * e coloca o primeiro taxista de verdade: Robson Tadeu, Ponto Jaguaribe.
 */
function taxi_migracao_tira_exemplos_e_robson(PDO $pdo): array
{
    // os exemplos criados pela migração anterior, mais qualquer "Taxista N" com o telefone de exemplo
    $st = $pdo->prepare('SELECT valor FROM configuracoes WHERE chave = ?');
    $st->execute(['migracao:taxistas-exemplo-2026-12']);
    $anterior = json_decode((string)$st->fetchColumn(), true) ?: [];
    $ids = array_map('intval', $anterior['criados'] ?? []);

    $st = $pdo->prepare("SELECT id FROM taxistas WHERE telefone = ? AND nome REGEXP '^Taxista [0-9]+$'");
    $st->execute([TAXI_TELEFONE_EXEMPLO]);
    $ids = array_values(array_unique(array_merge($ids, array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)))));

    $toques = 0;
    if ($ids) {
        $lista = implode(',', $ids); // só inteiros
        try {
            $toques = $pdo->exec("DELETE FROM chamadas WHERE taxista_id IN ($lista)");
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { throw $e; } // sem tabela do contador ainda: nada a apagar
        }
        $pdo->exec("DELETE FROM taxistas WHERE id IN ($lista)");
    }

    // Robson Tadeu — Ponto Jaguaribe
    $ponto = $pdo->prepare('SELECT id FROM pontos WHERE slug = ?');
    $ponto->execute(['jaguaribe']);
    $pontoId = (int)$ponto->fetchColumn();
    $robson = null;
    if ($pontoId) {
        $pdo->prepare("INSERT INTO taxistas (ponto_id, nome, carro, telefone, whatsapp, foto, ordem, ativo)
                       VALUES (?, 'Robson Tadeu', 'Onix Sedan prata', '(12) 99605-6692', '', '', 1, 1)")
            ->execute([$pontoId]);
        $robson = (int)$pdo->lastInsertId();
    }

    return ['exemplos_apagados' => $ids, 'toques_de_teste_apagados' => $toques, 'robson' => $robson, 'em' => date('c')];
}

/* Foto do Robson Tadeu (provisória; trocar por uma melhor depois) */
function taxi_migracao_foto_robson(PDO $pdo): array
{
    $st = $pdo->prepare("UPDATE taxistas SET foto = 'fotos/robson-tadeu.jpg' WHERE nome = 'Robson Tadeu' AND telefone = '(12) 99605-6692'");
    $st->execute();
    return ['atualizados' => $st->rowCount(), 'em' => date('c')];
}

/*
 * Coloca um taxista num ponto (pelo slug do ponto). Se já existir um com o
 * mesmo telefone nesse ponto, só reativa e atualiza os dados.
 */
function taxi_adicionar_taxista(PDO $pdo, string $slugPonto, string $nome, string $carro, string $telefone, string $foto = ''): array
{
    $st = $pdo->prepare('SELECT id FROM pontos WHERE slug = ?');
    $st->execute([$slugPonto]);
    $pontoId = (int)$st->fetchColumn();
    if (!$pontoId) {
        return ['erro' => "ponto $slugPonto não encontrado"];
    }
    $st = $pdo->prepare('SELECT id FROM taxistas WHERE ponto_id = ? AND telefone = ? ORDER BY id LIMIT 1');
    $st->execute([$pontoId, $telefone]);
    $id = (int)$st->fetchColumn();
    if ($id) {
        $pdo->prepare('UPDATE taxistas SET nome = ?, carro = ?, foto = ?, ativo = 1 WHERE id = ?')
            ->execute([$nome, $carro, $foto, $id]);
        return ['atualizado' => $id, 'em' => date('c')];
    }
    $ordem = (int)$pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM taxistas WHERE ponto_id = ' . $pontoId)->fetchColumn();
    $pdo->prepare("INSERT INTO taxistas (ponto_id, nome, carro, telefone, whatsapp, foto, ordem, ativo)
                   VALUES (?, ?, ?, ?, '', ?, ?, 1)")
        ->execute([$pontoId, $nome, $carro, $telefone, $foto, $ordem]);
    return ['criado' => (int)$pdo->lastInsertId(), 'em' => date('c')];
}
