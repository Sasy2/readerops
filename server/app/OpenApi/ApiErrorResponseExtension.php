<?php

namespace App\OpenApi;

use App\Exceptions\ApiErrorRenderer;
use Dedoc\Scramble\Support\ExceptionToResponseExtensions\HttpExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApi;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Makes Swagger show the real API error shape (App\Exceptions\ApiErrorRenderer)
 * instead of Laravel's default { message, errors }. Registered after Scramble's own
 * exception extensions, so it takes priority over them.
 */
class ApiErrorResponseExtension extends HttpExceptionToResponseExtension
{
    public function shouldHandle(Type $type)
    {
        return $type instanceof ObjectType && (
            $type->isInstanceOf(ValidationException::class)
            || $type->isInstanceOf(AuthenticationException::class)
            || $type->isInstanceOf(AuthorizationException::class)
            || $type->isInstanceOf(RecordsNotFoundException::class)
            || $type->isInstanceOf(HttpException::class)
        );
    }

    /**
     * @param  ObjectType  $type
     */
    public function toResponse(Type $type)
    {
        $status = $this->statusFor($type);
        if ($status === null) {
            return null;
        }

        $error = (new OpenApi\ObjectType)
            ->addProperty('code', (new OpenApi\StringType)->enum([ApiErrorRenderer::codeFor($status)]))
            ->addProperty('message', (new OpenApi\StringType)->example(ApiErrorRenderer::messageFor($status)))
            ->addProperty('details', $this->detailsSchema($status))
            ->addProperty('request_id', (new OpenApi\StringType)->nullable(true)
                ->setDescription('Echo of the X-Request-Id header; quote it when reporting a problem.'))
            ->setRequired(['code', 'message', 'details', 'request_id']);

        return Response::make($status)
            ->setDescription(ApiErrorRenderer::messageFor($status))
            ->setContent('application/json', Schema::fromType(
                (new OpenApi\ObjectType)->addProperty('error', $error)->setRequired(['error'])
            ));
    }

    /**
     * Inline responses: the status of an HttpException depends on how it is thrown.
     */
    public function reference(ObjectType $type)
    {
        return null;
    }

    private function statusFor(ObjectType $type): ?int
    {
        return match (true) {
            $type->isInstanceOf(ValidationException::class) => 422,
            $type->isInstanceOf(AuthenticationException::class) => 401,
            $type->isInstanceOf(AuthorizationException::class) => 403,
            $type->isInstanceOf(RecordsNotFoundException::class) => 404,
            // Same template lookup as Scramble's HttpException extension (see its toResponse).
            default => $this->getResponseCode(
                count($type->templateTypes ?? []) > 3 ? ($type->templateTypes[7] ?? null) : ($type->templateTypes[0] ?? null),
                $type,
            ),
        };
    }

    private function detailsSchema(int $status): OpenApi\Type
    {
        if ($status === 422) {
            return (new OpenApi\ObjectType)
                ->setDescription('Messages for each field that failed validation.')
                ->additionalProperties((new OpenApi\ArrayType)->setItems(new OpenApi\StringType));
        }

        return (new OpenApi\ObjectType)->nullable(true)
            ->setDescription('Extra information; null for most errors.');
    }
}
