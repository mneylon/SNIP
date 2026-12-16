<?php
declare(strict_types=1);

namespace Snip\AntiSpam;

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;

/**
 * Session-bound, one-use ALTCHA challenges.
 * Caller must hold the session lock from issue/verify through state persistence.
 * No external network service is used.
 */
final class ChallengeService
{
    private Altcha $altcha;
    private Pbkdf2 $algorithm;

    public function __construct(string $signingSecret, string $keySecret)
    {
        if (strlen($signingSecret) < 32 || strlen($keySecret) < 32 || $signingSecret === $keySecret) {
            throw new \InvalidArgumentException('Distinct strong ALTCHA secrets required.');
        }
        $this->altcha = new Altcha(hmacSignatureSecret: $signingSecret, hmacKeySignatureSecret: $keySecret);
        $this->algorithm = new Pbkdf2();
    }

    /** Replace the current session challenge; no paste contents are involved. */
    public function issue(array &$state): array
    {
        $expires = time() + 300;
        $challenge = $this->altcha->createChallenge(new CreateChallengeOptions(
            algorithm: $this->algorithm,
            cost: 5000,
            counter: random_int(500, 1000),
            expiresAt: $expires,
        ));
        if (!$challenge->signature) {
            throw new \RuntimeException('Unsigned challenge.');
        }
        $state = ['signature' => $challenge->signature, 'expires' => $expires];
        return $challenge->toArray();
    }

    /** Consume the issued challenge on success. Never trust a client session flag. */
    public function verify(mixed $encoded, array &$state): bool
    {
        if (!is_string($encoded) || strlen($encoded) > 8192 || $encoded === ''
            || !isset($state['signature'], $state['expires'])
            || !is_string($state['signature']) || !is_int($state['expires'])
            || $state['expires'] <= time()) {
            return false;
        }
        try {
            $payload = Payload::fromBase64($encoded);
            if (!is_string($payload->challenge->signature)
                || !hash_equals($state['signature'], $payload->challenge->signature)) {
                return false;
            }
            $result = $this->altcha->verifySolution(new VerifySolutionOptions(
                algorithm: $this->algorithm, payload: $payload
            ));
            if (!$result->verified) {
                return false;
            }
            $state = [];
            return true;
        } catch (\Throwable $error) {
            return false;
        }
    }
}
