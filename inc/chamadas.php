<?php
/*
 * Contador de chamadas.
 *
 * Conta quantas vezes tocaram em "WhatsApp" ou "Ligar" de cada taxista e
 * quantas vezes leram o QR Code de cada ponto. Não guarda IP, nome, telefone
 * nem nada de quem tocou: só o tipo, o taxista/ponto e a hora.
 *
 * Para não contar duas vezes a mesma pessoa tocando no mesmo botão (nem robôs
 * enchendo o contador), cada toque gera uma "marca" embaralhada que muda a
 * cada dia e é apagada depois de 2 dias:
 *   - o mesmo botão do mesmo aparelho conta 1 vez a cada 10 minutos;
 *   - o mesmo aparelho conta no máximo 60 vezes por dia.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/opcoes.php';

const TAXI_FUSO = 'America/Sao_Paulo';
const TAXI_TIPOS_CHAMADA = ['whatsapp', 'ligar', 'qr'];
const TAXI_JANELA_REPETIDA = 600;   // segundos
const TAXI_LIMITE_DIA = 60;

/* Roda um comando; se as tabelas do contador ainda não existem, cria e tenta de novo */
function taxi_com_tabelas_contador(PDO $pdo, callable $fazer)
{
    try {
        return $fazer();
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') { // tabela não existe
            throw $e;
        }
        require_once __DIR__ . '/instalacao.php';
        taxi_criar_tabelas($pdo);  // só CREATE TABLE IF NOT EXISTS
        return $fazer();
    }
}

function taxi_agora(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(TAXI_FUSO));
}

/* Marca embaralhada do dia (HMAC com uma chave que só o servidor conhece) */
function taxi_marca(string ...$partes): string
{
    $c = taxi_config();
    $chave = hash('sha256', 'taxicampos-contador|' . ($c['db_senha'] ?? '') . '|' . ($c['db_nome'] ?? ''), true);
    $dia = taxi_agora()->format('Y-m-d');
    return hash_hmac('sha256', $dia . '|' . implode('|', $partes), $chave);
}

/* Devolve true se o toque foi contado */
function taxi_registrar_chamada(PDO $pdo, string $tipo, string $alvo, string $aparelho): bool
{
    if (!in_array($tipo, TAXI_TIPOS_CHAMADA, true)) {
        return false;
    }

    $taxistaId = null;
    $pontoId = null;
    if ($tipo === 'qr') {
        $st = $pdo->prepare('SELECT id FROM pontos WHERE slug = ? AND ativo = 1');
        $st->execute([$alvo]);
        $pontoId = $st->fetchColumn();
        if ($pontoId === false) {
            return false;
        }
    } else {
        if (!TAXI_MOSTRAR_TAXISTAS || !ctype_digit($alvo)) {
            return false;
        }
        $st = $pdo->prepare('SELECT t.id, t.ponto_id FROM taxistas t
                               JOIN pontos p ON p.id = t.ponto_id AND p.ativo = 1
                              WHERE t.id = ? AND t.ativo = 1');
        $st->execute([(int)$alvo]);
        $linha = $st->fetch();
        if (!$linha) {
            return false;
        }
        $taxistaId = (int)$linha['id'];
        $pontoId = (int)$linha['ponto_id'];
    }

    return (bool)taxi_com_tabelas_contador($pdo, function () use ($pdo, $tipo, $alvo, $aparelho, $taxistaId, $pontoId) {
        $agora = taxi_agora();
        $agoraTxt = $agora->format('Y-m-d H:i:s');

        // limpa marcas antigas de vez em quando
        if (random_int(1, 50) === 1) {
            $pdo->prepare('DELETE FROM chamadas_controle WHERE ultimo < ?')
                ->execute([$agora->modify('-2 days')->format('Y-m-d H:i:s')]);
        }

        // mesmo botão, mesmo aparelho, há menos de 10 minutos → não conta de novo
        $marcaBotao = taxi_marca('botao', $aparelho, $tipo, $alvo);
        $st = $pdo->prepare('SELECT ultimo FROM chamadas_controle WHERE marca = ?');
        $st->execute([$marcaBotao]);
        $ultimo = $st->fetchColumn();
        if ($ultimo !== false
            && $agora->getTimestamp() - (new DateTimeImmutable($ultimo, new DateTimeZone(TAXI_FUSO)))->getTimestamp() < TAXI_JANELA_REPETIDA) {
            return false;
        }

        // limite por aparelho por dia
        $marcaDia = taxi_marca('dia', $aparelho);
        $st = $pdo->prepare('SELECT contagem FROM chamadas_controle WHERE marca = ?');
        $st->execute([$marcaDia]);
        if ((int)$st->fetchColumn() >= TAXI_LIMITE_DIA) {
            return false;
        }

        $guardar = $pdo->prepare('INSERT INTO chamadas_controle (marca, contagem, ultimo) VALUES (?, 1, ?)
                                  ON DUPLICATE KEY UPDATE contagem = contagem + 1, ultimo = VALUES(ultimo)');
        $guardar->execute([$marcaBotao, $agoraTxt]);
        $guardar->execute([$marcaDia, $agoraTxt]);

        $pdo->prepare('INSERT INTO chamadas (tipo, taxista_id, ponto_id, criado_em) VALUES (?, ?, ?, ?)')
            ->execute([$tipo, $taxistaId, $pontoId, $agoraTxt]);
        return true;
    });
}
