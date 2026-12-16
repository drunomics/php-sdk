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

use Mcp\Schema\Content\ResourceContents;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Schema\Extension\Skills\Skill;
use Mcp\Schema\Extension\Skills\SkillMetadata;
use Mcp\Schema\Extension\Skills\SkillResource;
use Mcp\Server\Skill\SkillCatalogInterface;

/**
 * Serves SKILL.md files kept in memory, keyed by URI, below `skill://kb/`.
 */
final class InMemorySkillCatalog implements SkillCatalogInterface
{
    /**
     * @param array<string, string> $files
     */
    public function __construct(public array $files)
    {
    }

    public function getUriPrefix(): string
    {
        return 'skill://kb/';
    }

    public function all(): array
    {
        return array_values(array_filter(array_map($this->get(...), array_keys($this->files))));
    }

    public function get(string $uri): ?Skill
    {
        if (!isset($this->files[$uri])) {
            return null;
        }

        $content = $this->files[$uri];
        $metadata = new SkillMetadata(basename(\dirname($uri)), 'Handle a bounce.');

        return new Skill($uri, $metadata, [new SkillResource($uri, 'sha256:'.hash('sha256', $content), \strlen($content))]);
    }

    public function read(string $uri): ?ResourceContents
    {
        if (!isset($this->files[$uri])) {
            return null;
        }

        return new TextResourceContents($uri, 'text/markdown', $this->files[$uri]);
    }
}
