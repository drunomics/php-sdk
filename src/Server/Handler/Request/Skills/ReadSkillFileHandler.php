<?php

/*
 * This file is part of the official PHP MCP SDK.
 *
 * A collaboration between Symfony and the PHP Foundation.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Mcp\Server\Handler\Request\Skills;

use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\ReadResourceRequest;
use Mcp\Schema\Result\ReadResourceResult;
use Mcp\Server\Handler\Request\RequestHandlerInterface;
use Mcp\Server\RequestContext;
use Mcp\Server\Session\SessionInterface;
use Mcp\Server\Skill\SkillCatalogInterface;

/**
 * Answers `resources/read` for the files below a skill catalog's URI prefix.
 *
 * @implements RequestHandlerInterface<ReadResourceResult>
 *
 * @author Wolfgang Ziegler <fago@wolfgangziegler.net>
 */
final class ReadSkillFileHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly SkillCatalogInterface $catalog,
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request instanceof ReadResourceRequest && str_starts_with($request->uri, $this->catalog->getUriPrefix());
    }

    /**
     * @return Response<ReadResourceResult>|Error
     */
    public function handle(Request $request, SessionInterface $session): Response|Error
    {
        \assert($request instanceof ReadResourceRequest);

        $contents = $this->catalog->read($request->uri);
        if (null !== $contents) {
            return new Response($request->getId(), new ReadResourceResult([$contents]));
        }

        $message = \sprintf('Resource not found for uri: "%s".', $request->uri);
        if ((new RequestContext($session, $request))->getProtocolVersion()->usesInvalidParamsForResourceNotFound()) {
            return Error::forInvalidParams($message, $request->getId(), ['uri' => $request->uri]);
        }

        return Error::forResourceNotFound($message, $request->getId());
    }
}
