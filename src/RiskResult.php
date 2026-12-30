<?php

declare(strict_types=1);

namespace Captchala;

/** The answer of Client::risk(). */
class RiskResult
{
    public const ALLOW = 'allow';         // go ahead
    public const CHALLENGE = 'challenge'; // ask for one more proof: a CAPTCHA, a code by SMS or e-mail, manual review
    public const DENY = 'deny';           // refuse the action

    private array $raw;
    private ?string $error;

    public function __construct(array $raw, ?string $error = null)
    {
        $this->raw = $error === null ? $raw : [];
        $this->error = $error;
    }

    /** False when there was no answer (network, credentials, rate limit): see getError(). */
    public function isOk(): bool
    {
        return $this->error === null;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    /** allow, challenge or deny; null when there was no answer. */
    public function getRecommendation(): ?string
    {
        return $this->raw['recommendation'] ?? null;
    }

    /** The recommendation, or $fallback when there was no answer: 'allow' for most actions, 'challenge' for payments. */
    public function recommendationOr(string $fallback): string
    {
        return $this->getRecommendation() ?? $fallback;
    }

    /** 0 to 100, higher = riskier; null when nothing is known (no valid token). */
    public function getRisk(): ?int
    {
        return is_numeric($this->raw['risk'] ?? null) ? (int) $this->raw['risk'] : null;
    }

    /** human, bot, agent or unknown. */
    public function getVisitor(): string
    {
        return is_string($this->raw['visitor'] ?? null) ? $this->raw['visitor'] : 'unknown';
    }

    /** Details of an AI agent: verified, kind, name, confidence. Null when it is not one. */
    public function getAgent(): ?array
    {
        return is_array($this->raw['agent'] ?? null) ? $this->raw['agent'] : null;
    }

    /** @return string[] up to three broad reasons */
    public function getReasons(): array
    {
        return array_values(array_filter((array) ($this->raw['reasons'] ?? []), 'is_string'));
    }

    /** The visitor passed the CAPTCHA the script showed for this action. */
    public function isChallengePassed(): bool
    {
        return ($this->raw['challenge_passed'] ?? null) === true;
    }

    public function getVerdictId(): ?string
    {
        return $this->raw['verdict_id'] ?? null;
    }

    /** Pass it to Client::outcome(). */
    public function getEventId(): ?string
    {
        return $this->raw['event_id'] ?? null;
    }

    /** The limit of your own that was exceeded: scene, per, max, hours. */
    public function getLimit(): ?array
    {
        return is_array($this->raw['limit'] ?? null) ? $this->raw['limit'] : null;
    }

    /** Risk over time: score, level, categories. Null while it is switched off or there is nothing to say. */
    public function getAwareness(): ?array
    {
        return is_array($this->raw['awareness'] ?? null) ? $this->raw['awareness'] : null;
    }

    public function isTokenValid(): bool
    {
        return ($this->raw['token']['valid'] ?? null) === true;
    }

    /** missing, invalid, expired, already_used or action_mismatch; null when the token is valid. */
    public function getTokenError(): ?string
    {
        return $this->raw['token']['error'] ?? null;
    }

    /** Null when no IP was sent. */
    public function getIpMatch(): ?bool
    {
        return $this->raw['token']['ip_match'] ?? null;
    }

    /** The whole answer. */
    public function toArray(): array
    {
        return $this->raw;
    }
}
