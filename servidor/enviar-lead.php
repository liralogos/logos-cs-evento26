<?php
// Publicar em: public_html/enviar-lead.php (Locaweb). NÃO publicar pelo GitHub.
// Config com a chave do Resend fica fora do public_html: /home/logoscs1/private/config.php
declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

$config = require '/home/logoscs1/private/config.php';

function campo(string $nome): string {
    return trim((string)($_POST[$nome] ?? ''));
}

function falha(int $codigo, string $mensagem): void {
    http_response_code($codigo);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Não foi possível enviar</title>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:48px auto;padding:0 20px">'
        . '<h1>Não foi possível enviar seus dados</h1><p>' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="/landingpage/">Voltar para o formulário</a></p></body></html>';
    exit;
}

$nome        = campo('Nome');
$email       = campo('Email');
$empresa     = campo('Empresa');
$cargo       = campo('Cargo');
$colaboradores = campo('Colaboradores');
$whatsapp    = campo('WhatsApp');
$adequada    = campo('Adequada_NR-1'); // PHP troca espaço por sublinhado no nome do campo
$consent     = campo('Consentimento');

if ($nome === '' || $empresa === '' || $cargo === '' || $colaboradores === '' || $whatsapp === '' || $adequada === '') {
    falha(400, 'Preencha todos os campos obrigatórios.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    falha(400, 'Informe um e-mail válido.');
}
if (!preg_match('/^[0-9 ()+\-]{10,20}$/', $whatsapp)) {
    falha(400, 'Informe um número de WhatsApp válido.');
}
if (!in_array($adequada, ['Sim', 'Não'], true)) {
    falha(400, 'Responda se a empresa já está adequada à nova NR-1.');
}
if ($consent !== 'Sim') {
    falha(400, 'É necessário concordar com o uso dos dados.');
}

$texto = "Novo lead: calculadora de ROI em saúde mental\n\n"
    . "Nome: $nome\n"
    . "E-mail: $email\n"
    . "WhatsApp: $whatsapp\n"
    . "Empresa: $empresa\n"
    . "Cargo: $cargo\n"
    . "Número de colaboradores: $colaboradores\n"
    . "Empresa já adequada à nova NR-1: $adequada\n"
    . "Consentimento: sim\n"
    . "Data: " . date('d/m/Y H:i') . " (Brasília)\n";

$payload = json_encode([
    'from'     => $config['from'],
    'to'       => [$config['to']],
    'reply_to' => $email,
    'subject'  => 'Novo lead: calculadora de ROI em saúde mental',
    'text'     => $texto,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.resend.com/emails');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $config['resend_api_key'],
        'Content-Type: application/json',
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
]);
$resposta = curl_exec($ch);
$status   = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resposta === false || $status < 200 || $status >= 300) {
    error_log('enviar-lead: falha Resend, status ' . $status);
    falha(502, 'Tivemos um problema para registrar seu acesso. Tente novamente em instantes.');
}

$_SESSION['calculadora_liberada'] = true;
header('Location: /calculadora-roi.php', true, 303);
exit;
