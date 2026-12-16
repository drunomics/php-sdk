<?php

/*
 * This file is part of the official PHP MCP SDK.
 *
 * A collaboration between Symfony and the PHP Foundation.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Mcp\Tests\Unit\Server\Skill;

use Mcp\Schema\Enum\ProtocolVersion;
use Mcp\Schema\RequestMeta;
use Mcp\Server\Server;
use Mcp\Server\Skill\SkillCatalogInterface;
use Mcp\Server\Stateless\StatelessProtocol;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Serves skills registered from code through the real dispatch path.
 */
class SkillCatalogDispatchTest extends TestCase
{
    private const FIXTURES = __DIR__.'/Fixtures/skills';

    private const SKILL_MD = "---\nname: brevo-mail\ndescription: Handle a bounce.\n---\nRead the guide.\n";

    #[TestDox('skills/list asks the catalog on every request')]
    public function testListAsksTheCatalogOnEveryRequest(): void
    {
        $catalog = self::catalog();
        $protocol = self::protocol($catalog);

        $catalog->files = [];
        $empty = self::call($protocol, 'skills/list');
        $catalog->files = ['skill://kb/ops/brevo-mail/SKILL.md' => self::SKILL_MD];
        $one = self::call($protocol, 'skills/list');

        $this->assertSame([], $empty['body']['result']['skills']);
        $this->assertSame(['skill://kb/ops/brevo-mail/SKILL.md'], array_column($one['body']['result']['skills'], 'uri'));
    }

    #[TestDox('skills/get and resources/read serve catalog skills with matching digests')]
    public function testGetAndReadServeCatalogSkills(): void
    {
        $protocol = self::protocol(self::catalog());

        $get = self::call($protocol, 'skills/get', ['uri' => 'skill://kb/ops/brevo-mail/SKILL.md']);
        $read = self::call($protocol, 'resources/read', ['uri' => 'skill://kb/ops/brevo-mail/SKILL.md']);

        $text = $read['body']['result']['contents'][0]['text'];
        $this->assertSame(self::SKILL_MD, $text);
        $this->assertSame('sha256:'.hash('sha256', $text), $get['body']['result']['skill']['resources'][0]['digest']);
    }

    #[TestDox('reading a missing file below the prefix answers Invalid params')]
    public function testReadingAMissingFileIsInvalidParams(): void
    {
        $answer = self::call(self::protocol(self::catalog()), 'resources/read', ['uri' => 'skill://kb/ops/missing/SKILL.md']);

        $this->assertSame(-32602, $answer['body']['error']['code']);
    }

    #[TestDox('catalog and directory skills are listed together')]
    public function testCatalogAndDirectorySkillsAreListedTogether(): void
    {
        $protocol = Server::builder()
            ->setServerInfo('test-server', '1.0.0')
            ->addSkillsFromDirectory(self::FIXTURES)
            ->addSkillCatalog(self::catalog())
            ->buildStateless([ProtocolVersion::V2026_07_28]);

        $uris = array_column(self::call($protocol, 'skills/list')['body']['result']['skills'], 'uri');
        $read = self::call($protocol, 'resources/read', ['uri' => 'skill://code-review/SKILL.md']);

        $this->assertContains('skill://kb/ops/brevo-mail/SKILL.md', $uris);
        $this->assertContains('skill://code-review/SKILL.md', $uris);
        $this->assertArrayHasKey('result', $read['body']);
    }

    private static function catalog(): InMemorySkillCatalog
    {
        return new InMemorySkillCatalog(['skill://kb/ops/brevo-mail/SKILL.md' => self::SKILL_MD]);
    }

    private static function protocol(SkillCatalogInterface $catalog): StatelessProtocol
    {
        return Server::builder()
            ->setServerInfo('test-server', '1.0.0')
            ->addSkillCatalog($catalog)
            ->buildStateless([ProtocolVersion::V2026_07_28]);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    private static function call(StatelessProtocol $protocol, string $method, array $params = []): array
    {
        $headers = [
            'MCP-Protocol-Version' => ProtocolVersion::V2026_07_28->value,
            'Mcp-Method' => $method,
        ];
        if (isset($params['uri']) && 'resources/read' === $method) {
            $headers['Mcp-Name'] = $params['uri'];
        }

        $params['_meta'] = [
            RequestMeta::PROTOCOL_VERSION => ProtocolVersion::V2026_07_28->value,
            RequestMeta::CLIENT_CAPABILITIES => new \stdClass(),
        ];

        $result = $protocol->handle(
            json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], \JSON_THROW_ON_ERROR),
            $headers,
        );

        return [
            'status' => $result->httpStatus,
            'body' => json_decode($result->toJson(), true, flags: \JSON_THROW_ON_ERROR),
        ];
    }
}
