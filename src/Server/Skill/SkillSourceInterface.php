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
 * Answers `skills/list` and `skills/get`.
 *
 * Called on every request, so a source may return different skills per request, e.g. per user.
 *
 * @author Wolfgang Ziegler <fago@wolfgangziegler.net>
 */
interface SkillSourceInterface
{
    /**
     * The skills to list. May be partial: unlisted skills stay reachable through get().
     *
     * @return list<Skill>
     */
    public function all(): array;

    /**
     * The skill whose SKILL.md is at $uri, or null if this source does not serve it.
     */
    public function get(string $uri): ?Skill;
}
