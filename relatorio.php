<?php
/*
 * Relatório do contador de chamadas: taxicampos.com.br/relatorio.php
 *
 * Entra com a senha do banco de dados (a mesma criada na Hostinger),
 * assim só quem cuida do site consegue ver. Nenhum link do site leva aqui.
 */
declare(strict_types=1);

require __DIR__ . '/inc/chamadas.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header_remove('X-Powered-By');

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('taxicampos_relatorio');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$h = static fn($t) => htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrfOk = static fn() => hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));

function pagina(string $titulo, string $corpo): never
{
    ?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> — TaxiCampos</title>
<link rel="icon" type="image/png" href="icones/favicon-64.png">
<link rel="stylesheet" href="estilo.css">
<style>
  .rel { max-width: 1040px; margin: 0 auto; padding: 40px var(--margem) 80px; }
  .rel h1 { font-family: var(--display); font-weight: 900; text-transform: uppercase; font-size: clamp(2.4rem, 7vw, 4rem); line-height: .95; margin: 8px 0 10px; }
  .rel h2 { font-family: var(--display); font-weight: 800; text-transform: uppercase; font-size: 1.7rem; margin: 44px 0 14px; }
  .rel__topo { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
  .rel__nota { color: var(--creme-fraco); font-size: .95rem; max-width: 640px; }
  .periodos { display: flex; flex-wrap: wrap; gap: 8px; margin: 22px 0 8px; }
  .periodos a { padding: 9px 16px; border-radius: 999px; border: 1px solid rgba(255,255,255,.18); color: var(--creme); text-decoration: none; font-weight: 600; font-size: .92rem; }
  .periodos a[aria-current] { background: var(--amarelo); border-color: var(--amarelo); color: var(--noite); }
  .numeros { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-top: 18px; }
  .numero { background: var(--carvao); border: 1px solid rgba(255,255,255,.08); border-radius: 16px; padding: 18px 20px; }
  .numero b { display: block; font-family: var(--display); font-weight: 900; font-size: 2.6rem; line-height: 1; color: var(--amarelo); }
  .numero span { color: var(--creme-fraco); font-size: .92rem; }
  .tabela { width: 100%; border-collapse: collapse; background: var(--carvao); border-radius: 16px; overflow: hidden; font-size: .95rem; }
  .tabela th, .tabela td { padding: 11px 14px; text-align: left; border-bottom: 1px solid rgba(255,255,255,.07); }
  .tabela th { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--creme-fraco); font-weight: 700; }
  .tabela td.n, .tabela th.n { text-align: right; font-variant-numeric: tabular-nums; }
  .tabela tr:last-child td { border-bottom: 0; }
  .tabela .zero { color: var(--creme-fraco); }
  .tabela small { color: var(--creme-fraco); }
  .rolar { overflow-x: auto; border-radius: 16px; }
  .entrar { max-width: 420px; margin: 12vh auto 0; padding: 0 var(--margem); }
  .entrar label { display: block; font-weight: 700; margin: 22px 0 8px; }
  .entrar input { width: 100%; padding: 14px 16px; border-radius: 12px; border: 1px solid rgba(255,255,255,.18); background: var(--carvao); color: var(--creme); font: inherit; }
  .entrar .btn { margin-top: 16px; width: 100%; justify-content: center; }
  .erro { color: #ff8a80; font-weight: 600; margin-top: 14px; }
  .sair { background: none; border: 1px solid rgba(255,255,255,.18); color: var(--creme); border-radius: 999px; padding: 9px 16px; font: inherit; font-weight: 600; cursor: pointer; }
</style>
</head>
<body><?= $corpo ?></body>
</html><?php
    exit;
}

/* ---------- sair ---------- */
if (($_POST['acao'] ?? '') === 'sair' && $csrfOk()) {
    $_SESSION = [];
    session_destroy();
    header('Location: relatorio.php', true, 303);
    exit;
}

/* ---------- entrar ---------- */
$erro = '';
if (empty($_SESSION['ok']) && ($_POST['acao'] ?? '') === 'entrar') {
    $senhaBanco = '';
    try {
        $senhaBanco = (string)(taxi_config()['db_senha'] ?? '');
    } catch (Throwable $e) {
        $erro = 'O site ainda não está instalado.';
    }
    if ($erro === '' && $csrfOk() && $senhaBanco !== '' && hash_equals($senhaBanco, (string)($_POST['senha'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['ok'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        header('Location: relatorio.php', true, 303);
        exit;
    }
    sleep(2); // atrasa quem tenta adivinhar a senha
    $erro = $erro ?: 'Senha incorreta.';
}

if (empty($_SESSION['ok'])) {
    pagina('Relatório', '<main class="entrar">'
        . '<p class="rotulo">TaxiCampos</p>'
        . '<h1 class="display topo-simples__titulo">Relató<span class="amarelo">rio</span></h1>'
        . '<p class="topo-simples__texto">Entre com a senha do banco de dados, a mesma que você criou na Hostinger.</p>'
        . '<form method="post" autocomplete="off">'
        . '<input type="hidden" name="acao" value="entrar">'
        . '<input type="hidden" name="csrf" value="' . $h($_SESSION['csrf']) . '">'
        . '<label for="senha">Senha</label>'
        . '<input id="senha" name="senha" type="password" required autofocus autocomplete="current-password">'
        . ($erro !== '' ? '<p class="erro">' . $h($erro) . '</p>' : '')
        . '<button class="btn btn--amarelo" type="submit">Entrar</button>'
        . '</form></main>');
}

/* ---------- relatório ---------- */
$periodos = ['hoje' => 'Hoje', '7' => '7 dias', '30' => '30 dias', 'mes' => 'Este mês', 'tudo' => 'Tudo'];
$periodo = (string)($_GET['p'] ?? '30');
if (!isset($periodos[$periodo])) {
    $periodo = '30';
}
$agora = taxi_agora();
$desde = match ($periodo) {
    'hoje' => $agora->setTime(0, 0),
    '7'    => $agora->setTime(0, 0)->modify('-6 days'),
    '30'   => $agora->setTime(0, 0)->modify('-29 days'),
    'mes'  => $agora->modify('first day of this month')->setTime(0, 0),
    default => new DateTimeImmutable('2000-01-01', new DateTimeZone(TAXI_FUSO)),
};
$desdeTxt = $desde->format('Y-m-d H:i:s');

$pdo = taxi_db();
[$totais, $porTaxista, $porPonto] = taxi_com_tabelas_contador($pdo, function () use ($pdo, $desdeTxt) {
    $st = $pdo->prepare("SELECT tipo, COUNT(*) AS n FROM chamadas WHERE criado_em >= ? GROUP BY tipo");
    $st->execute([$desdeTxt]);
    $totais = ['whatsapp' => 0, 'ligar' => 0, 'qr' => 0];
    foreach ($st as $l) {
        $totais[$l['tipo']] = (int)$l['n'];
    }

    $st = $pdo->prepare("
        SELECT t.id, t.nome, p.numero, p.nome AS ponto,
               SUM(c.tipo = 'whatsapp') AS whatsapp, SUM(c.tipo = 'ligar') AS ligar, COUNT(c.id) AS total
          FROM taxistas t
          JOIN pontos p ON p.id = t.ponto_id
          LEFT JOIN chamadas c ON c.taxista_id = t.id AND c.criado_em >= ? AND c.tipo IN ('whatsapp', 'ligar')
         WHERE t.ativo = 1 AND p.ativo = 1
         GROUP BY t.id, t.nome, p.numero, p.nome, p.ordem
         ORDER BY total DESC, p.ordem, t.nome");
    $st->execute([$desdeTxt]);
    $porTaxista = $st->fetchAll();

    $st = $pdo->prepare("
        SELECT p.numero, p.nome,
               SUM(c.tipo IN ('whatsapp', 'ligar')) AS chamadas, SUM(c.tipo = 'qr') AS qr
          FROM pontos p
          LEFT JOIN chamadas c ON c.ponto_id = p.id AND c.criado_em >= ?
         WHERE p.ativo = 1
         GROUP BY p.id, p.numero, p.nome, p.ordem
         ORDER BY p.ordem, p.id");
    $st->execute([$desdeTxt]);
    $porPonto = $st->fetchAll();

    return [$totais, $porTaxista, $porPonto];
});

$num = static fn($v) => (int)$v === 0 ? '<span class="zero">0</span>' : (string)(int)$v;
$semPonto = static fn($nome) => preg_replace('/^ponto\s+/iu', '', (string)$nome);

$abas = '';
foreach ($periodos as $chave => $rotulo) {
    $abas .= '<a href="?p=' . $h($chave) . '"' . ((string)$chave === $periodo ? ' aria-current="page"' : '') . '>' . $h($rotulo) . '</a>';
}

$linhasTaxistas = '';
foreach ($porTaxista as $t) {
    $linhasTaxistas .= '<tr><td>' . $h($t['nome']) . '<br><small>Ponto ' . $h($t['numero']) . ' · ' . $h($semPonto($t['ponto'])) . '</small></td>'
        . '<td class="n">' . $num($t['whatsapp']) . '</td><td class="n">' . $num($t['ligar']) . '</td>'
        . '<td class="n"><strong>' . $num($t['total']) . '</strong></td></tr>';
}

$linhasPontos = '';
foreach ($porPonto as $p) {
    $linhasPontos .= '<tr><td>Ponto ' . $h($p['numero']) . ' · ' . $h($semPonto($p['nome'])) . '</td>'
        . '<td class="n">' . $num($p['chamadas']) . '</td><td class="n">' . $num($p['qr']) . '</td></tr>';
}

$chamadas = $totais['whatsapp'] + $totais['ligar'];

pagina('Relatório', '<main class="rel">'
    . '<div class="rel__topo"><p class="rotulo">TaxiCampos · Contador de chamadas</p>'
    . '<form method="post"><input type="hidden" name="acao" value="sair"><input type="hidden" name="csrf" value="' . $h($_SESSION['csrf']) . '">'
    . '<button class="sair" type="submit">Sair</button></form></div>'
    . '<h1>Relató<span class="amarelo">rio</span></h1>'
    . '<p class="rel__nota">Cada número é um toque no botão. O mesmo celular tocando no mesmo botão conta uma vez a cada 10 minutos. '
    . 'Um toque mostra o interesse do passageiro, mas não garante que a corrida aconteceu.</p>'
    . '<nav class="periodos" aria-label="Período">' . $abas . '</nav>'
    . '<div class="numeros">'
    . '<div class="numero"><b>' . $chamadas . '</b><span>chamadas no total</span></div>'
    . '<div class="numero"><b>' . $totais['whatsapp'] . '</b><span>pelo WhatsApp</span></div>'
    . '<div class="numero"><b>' . $totais['ligar'] . '</b><span>por ligação</span></div>'
    . '<div class="numero"><b>' . $totais['qr'] . '</b><span>leituras do QR Code dos pontos</span></div>'
    . '</div>'
    . '<h2>Por taxista</h2>'
    . '<div class="rolar"><table class="tabela"><thead><tr><th>Taxista</th><th class="n">WhatsApp</th><th class="n">Ligar</th><th class="n">Total</th></tr></thead>'
    . '<tbody>' . $linhasTaxistas . '</tbody></table></div>'
    . '<h2>Por ponto</h2>'
    . '<div class="rolar"><table class="tabela"><thead><tr><th>Ponto</th><th class="n">Chamadas</th><th class="n">QR Code lido</th></tr></thead>'
    . '<tbody>' . $linhasPontos . '</tbody></table></div>'
    . '</main>');
