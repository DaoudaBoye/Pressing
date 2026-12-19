<?php

declare(strict_types=1);

namespace App\Core\Http;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Rend toutes les erreurs de l'API au format RFC 9457 (application/problem+json).
 */
final class ProblemDetails
{
    public const CONTENT_TYPE = 'application/problem+json';

    public static function render(Throwable $e, Request $request): JsonResponse
    {
        [$status, $title, $detail, $extra] = self::describe($e);

        $body = array_filter([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => '/'.ltrim($request->path(), '/'),
        ], fn ($value) => $value !== null) + $extra;

        if ($status >= 500 && config('app.debug')) {
            $body['debug'] = [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ];
        }

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return new JsonResponse($body, $status, $headers + ['Content-Type' => self::CONTENT_TYPE]);
    }

    /**
     * @return array{0:int, 1:string, 2:?string, 3:array<string, mixed>}
     */
    private static function describe(Throwable $e): array
    {
        return match (true) {
            $e instanceof ValidationException => [
                422,
                'Données invalides',
                'Un ou plusieurs champs sont invalides.',
                ['errors' => $e->errors()],
            ],
            $e instanceof AuthenticationException => [401, 'Non authentifié', 'Veuillez vous connecter.', []],
            $e instanceof AuthorizationException => [403, 'Action non autorisée', $e->getMessage() ?: null, []],
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => [404, 'Ressource introuvable', null, []],
            $e instanceof HttpExceptionInterface => [
                $e->getStatusCode(),
                self::titleFor($e->getStatusCode()),
                $e->getMessage() ?: null,
                [],
            ],
            default => [500, 'Erreur interne', 'Une erreur inattendue est survenue.', []],
        };
    }

    private static function titleFor(int $status): string
    {
        return match ($status) {
            400 => 'Requête invalide',
            403 => 'Action non autorisée',
            404 => 'Ressource introuvable',
            405 => 'Méthode non autorisée',
            409 => 'Conflit',
            419 => 'Session expirée',
            423 => 'Ressource verrouillée',
            429 => 'Trop de requêtes',
            503 => 'Service indisponible',
            default => 'Erreur',
        };
    }
}
