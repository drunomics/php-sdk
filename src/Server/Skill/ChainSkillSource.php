<?php

/*
 * This file is part of the official PHP MCP SDK.
 *
 * A collaboration between Symfony and the PHP Foundation.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Mcp\Server\Skill;

use Mcp\Schema\Extension\Skills\Skill;

/**
 * Combines several skill sources into one.
 *
 * @author Wolfgang Ziegler <fago@wolfgangziegler.net>
 */
final class ChainSkillSource implements SkillSourceInterface
{
    /**
     * @var list<SkillSourceInterface>
     */
    private array $sources = [];

    /**
     * Adds a source; earlier sources win on the same URI.
     */
    public function add(SkillSourceInterface $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<Skill>
     */
    public function all(): array
    {
        $skills = [];
        foreach ($this->sources as $source) {
            foreach ($source->all() as $skill) {
                $skills[$skill->uri] ??= $skill;
            }
        }

        return array_values($skills);
    }

    public function get(string $uri): ?Skill
    {
        foreach ($this->sources as $source) {
            $skill = $source->get($uri);
            if (null !== $skill) {
                return $skill;
            }
        }

        return null;
    }
}
