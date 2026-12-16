<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../ChallengeService.php';

use Snip\AntiSpam\ChallengeService;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;

function check(bool $value, string $label): void {
    if (!$value) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
    echo "PASS: $label\n";
}
$a = str_repeat('a', 64);
$b = str_repeat('b', 64);
$service = new ChallengeService($a, $b);
$solver = new Altcha(hmacSignatureSecret: $a, hmacKeySignatureSecret: $b);
$state = [];
$challenge = Challenge::fromArray($service->issue($state));
$solution = $solver->solveChallenge(new SolveChallengeOptions(algorithm: new Pbkdf2(), challenge: $challenge, timeout: 60));
check($solution !== null, 'official library solves challenge');
$payload = (new Payload($challenge, $solution))->toBase64();
$other = [];
check(!$service->verify($payload, $other), 'reject different session');
check(!$service->verify('', $state), 'reject empty payload');
check(!$service->verify([], $state), 'reject non-string payload');
check(!$service->verify(str_repeat('a',8193), $state), 'reject oversized payload');
check(!$service->verify('invalid!', $state), 'reject malformed payload');
$expired = $state;
$expired['expires'] = time() - 1;
check(!$service->verify($payload, $expired), 'reject expired session challenge');
$bad = $state;
$bad['signature'] = str_repeat('0',64);
check(!$service->verify($payload, $bad), 'reject mismatched signature');
check($service->verify($payload, $state), 'accept valid solution');
check($state === [], 'consume challenge');
check(!$service->verify($payload, $state), 'reject replay');
