<?php
declare(strict_types=1);
// Disposable loopback-only browser fixture. Never deploy this file.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../ChallengeService.php';
use Snip\AntiSpam\ChallengeService;
session_start();
$service = new ChallengeService(str_repeat('a',64), str_repeat('b',64));
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Cache-Control: no-store');
if ($path === '/widget.js') {
    header('Content-Type: text/javascript');
    readfile(__DIR__ . '/../../htdocs/static/altcha/altcha.js');
} elseif ($path === '/challenge') {
    $state = [];
    $challenge = $service->issue($state);
    $_SESSION['challenge'] = $state;
    header('Content-Type: application/json');
    echo json_encode($challenge, JSON_THROW_ON_ERROR);
} elseif ($path === '/verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = $_SESSION['challenge'] ?? [];
    $ok = $service->verify($_POST['altcha'] ?? null, $state);
    $_SESSION['challenge'] = $state;
    http_response_code($ok ? 200 : 403);
    echo $ok ? 'verified' : 'rejected';
} elseif ($path === '/') {
    header('Content-Type: text/html; charset=UTF-8');
    echo <<<'HTML'
<!doctype html><html lang="en"><meta charset="utf-8"><title>ALTCHA fixture</title>
<script type="module" src="/widget.js"></script>
<form action="/verify" method="post">
<altcha-widget name="altcha" challenge="/challenge" auto="off" configuration='{"humanInteractionSignature":false,"serverVerificationFields":false,"serverVerificationTimeZone":false,"workers":2}'></altcha-widget>
<button type="submit">Submit</button>
</form></html>
HTML;
} else {
    http_response_code(404);
}
