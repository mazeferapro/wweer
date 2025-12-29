<?php

namespace App\Controllers;

use App\Controllers\Controller;
use App\Models\File;
use App\Services\Storage;
use GuzzleHttp\Psr7\Stream;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpInternalServerErrorException;
use Slim\Exception\HttpNotFoundException;
use Slim\Http\ServerRequest;

class BlobController extends Controller
{
    protected const DOWNLOAD_PARAM_NAME = 'dl';

    protected const SHORTHAND_UNITS = [
        'K' => 1024,
        'M' => 1024 * 1024,
        'G' => 1024 * 1024 * 1024,
    ];

    protected Storage $storage;

    public function __construct(Storage $storage)
    {
        $this->storage = $storage;
    }

    public function show(ServerRequest $request, ResponseInterface $response, array $args, ?string $visibility = null): ResponseInterface
    {
        $file = new File(static::sanitizePath($args['path'] ?? ''));
        $visibility ??= Storage::VISIBILITY_PUBLIC;

        $stream = $this->storage->readStream($file->getPath(), $visibility);

        if (!$stream)
            throw new HttpNotFoundException($request);

        $response = $response->withBody(new Stream($stream));

        $file->setResource($stream);

        if ($mimeType = $file->getMimeType())
            $response = $response->withHeader('Content-Type', $mimeType);

        if ($request->getParam(static::DOWNLOAD_PARAM_NAME) || $mimeType === File::MIME_TYPE_BINARY)
            $response = $response->withHeader('Content-Disposition', 'attachment; filename="' . $file->getBaseName() . '"');

        $response = $this->setCacheMaxAge($response);

        return $response;
    }

    public function update(
        ServerRequest $request,
        ResponseInterface $response,
        array $args,
        ?string $visibility = null,
        ?string $content = null,
        ?string $encoding = null,
        ?int $maxSizeBytes = null
    ): ResponseInterface {
        $content ??= $request->getParam('content', '');
        $encoding ??= $request->getParam('encoding');
        $path ??=  $args['path'] ?? null;
        $visibility ??= $request->getParam('visibility', Storage::VISIBILITY_PRIVATE);
        $maxSizeBytes ??= static::parseBytes(\ini_get('upload_max_filesize') ?: '2M');

        if (
            empty($content) || empty($path) ||
            $visibility !== Storage::VISIBILITY_PUBLIC && $visibility !== Storage::VISIBILITY_PRIVATE
        )
            throw new HttpBadRequestException($request);

        $path = static::sanitizePath($path);

        if ($encoding === 'base64')
            $content = base64_decode($content);

        if (strlen($content) > $maxSizeBytes)
            throw new HttpBadRequestException($request);

        $successStatus = $this->storage->has($path, $visibility) ? 204 : 201;

        if (!$this->storage->write($path, $content, $visibility))
            throw new HttpInternalServerErrorException($request);

        return $response->withStatus($successStatus);
    }

    protected static function sanitizePath(string $path): string
    {
        return str_replace('..', '', $path);
    }

    protected static function parseBytes(string $shorthand): int
    {
        $number = (int) filter_var($shorthand, FILTER_SANITIZE_NUMBER_INT);
        $unit = strtoupper(substr($shorthand, -1));

        return $number * (static::SHORTHAND_UNITS[$unit] ?? 1);
    }
}
