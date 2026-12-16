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

use Mcp\Schema\Content\ResourceContents;

/**
 * Skills registered from code, e.g. generated from a database.
 *
 * The catalog serves every file below its URI prefix through `resources/read`. Its files are not
 * registered as resources, so they stay out of `resources/list`.
 *
 * @author Wolfgang Ziegler <fago@wolfgangziegler.net>
 */
interface SkillCatalogInterface extends SkillSourceInterface
{
    /**
     * The URI prefix of every skill file this catalog serves, e.g. `skill://kb/`.
     */
    public function getUriPrefix(): string;

    /**
     * The contents of the skill file at $uri, or null if there is none.
     *
     * The bytes must match the digest the skill's entry lists for $uri.
     */
    public function read(string $uri): ?ResourceContents;
}
