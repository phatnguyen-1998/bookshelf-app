<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/v1/books/*')) {
                return response()->json(['message' => '書籍が見つかりませんでした。'], 404);
            }
        });
    }

    // Laravel 標準の message には英語の「(and 1 more error)」が付くため、最初のエラーだけを返す
    protected function invalidJson($request, ValidationException $exception)
    {
        return response()->json([
            'message' => $exception->validator->errors()->first(),
            'errors' => $exception->errors(),
        ], $exception->status);
    }
}
