<?php

declare(strict_types=1);

namespace Captchala\Tests;

use Captchala\Client;
use Captchala\RiskResult;
use PHPUnit\Framework\TestCase;

class FraudTest extends TestCase
{
    private array $calls = [];

    private function client(?array $answer): Client
    {
        $c = new Client('k', 's');
        $c->setTransport(function (string $url, array $data) use ($answer) {
            $this->calls[] = [$url, $data];
            return $answer;
        });
        return $c;
    }

    public function testRisk(): void
    {
        $c = $this->client(['recommendation' => 'challenge', 'risk' => 62, 'visitor' => 'agent', 'agent' => ['verified' => false, 'kind' => 'unknown', 'name' => null, 'confidence' => 85],
            'reasons' => ['network'], 'action' => 'signup', 'challenge_passed' => false, 'verdict_id' => 'vd_1', 'event_id' => 'ev_1', 'limit' => null,
            'awareness' => ['score' => 55, 'level' => 'medium', 'categories' => ['account_takeover']], 'token' => ['valid' => true, 'error' => null, 'ip_match' => true]]);
        $r = $c->risk('at_x', 'signup', ['ip' => '203.0.113.7', 'scene' => '', 'user' => ['id' => 1042, 'email' => '']]);
        $this->assertSame([[Client::RISK_URL, ['token' => 'at_x', 'action' => 'signup', 'ip' => '203.0.113.7', 'user' => ['id' => '1042']]]], $this->calls);
        $this->assertTrue($r->isOk());
        $this->assertSame(RiskResult::CHALLENGE, $r->recommendationOr('allow'));
        $this->assertSame([62, 'agent', 85, ['network'], 'ev_1', 'vd_1', null, 'medium', true, null, true], [$r->getRisk(), $r->getVisitor(), $r->getAgent()['confidence'], $r->getReasons(),
            $r->getEventId(), $r->getVerdictId(), $r->getLimit(), $r->getAwareness()['level'], $r->isTokenValid(), $r->getTokenError(), $r->getIpMatch()]);
    }

    public function testRiskWithoutAnAnswer(): void
    {
        foreach ([[null, 'request_failed'], [['error' => 'not_enabled', 'code' => -1], 'not_enabled'], [['code' => -1, 'msg' => 'http_502'], 'http_502'], [[], 'invalid_response']] as [$answer, $error]) {
            $r = $this->client($answer)->risk('at_x', 'login');
            $this->assertFalse($r->isOk());
            $this->assertSame([$error, null, 'allow', 'challenge', null, 'unknown'], [$r->getError(), $r->getRecommendation(), $r->recommendationOr('allow'), $r->recommendationOr('challenge'), $r->getRisk(), $r->getVisitor()]);
        }
    }

    public function testRiskWithoutToken(): void
    {
        $r = $this->client(['recommendation' => 'challenge', 'risk' => null, 'visitor' => 'unknown', 'token' => ['valid' => false, 'error' => 'missing', 'ip_match' => null]])->risk('', 'login');
        $this->assertSame([true, null, false, 'missing', null], [$r->isOk(), $r->getRisk(), $r->isTokenValid(), $r->getTokenError(), $r->getIpMatch()]);
    }

    public function testOutcomeAndErase(): void
    {
        $c = $this->client(['ok' => true]);
        $this->assertNull($c->outcome('ev_1', 'failed'));
        $this->assertNull($c->userOutcome(['email' => 'a@example.com'], 'fraud'));
        $this->assertNull($c->eraseUser(['id' => '1042']));
        $this->assertSame([[Client::OUTCOME_URL, ['event_id' => 'ev_1', 'outcome' => 'failed']], [Client::OUTCOME_URL, ['user' => ['email' => 'a@example.com'], 'outcome' => 'fraud']],
            [Client::ERASE_USER_URL, ['user' => ['id' => '1042']]]], $this->calls);
        $this->assertNotNull($c->outcome('', 'failed'));
        $this->assertNotNull($c->eraseUser(['country' => 'US']));
        $this->assertCount(3, $this->calls);
        $this->assertSame('invalid_user', $this->client(['error' => 'invalid_user', 'code' => -1])->eraseUser(['email' => 'x']));
    }
}
