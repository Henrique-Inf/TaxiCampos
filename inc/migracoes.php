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
