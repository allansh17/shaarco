<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     *
     * @throws \Exception
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($this->isCsrfMismatch($exception)) {
            if ($request->expectsJson()) {
                return parent::render($request, $exception);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $message = app()->getLocale() === 'ar'
                ? 'انتهت صلاحية الجلسة وتم تحديث الصفحة — يرجى المحاولة مرة أخرى.'
                : 'Your session expired. The page has been refreshed — please try again.';

            $input = $request->except(['password', 'password_confirmation', '_token']);

            return redirect()
                ->to($this->csrfMismatchRedirectUrl($request))
                ->withInput($input)
                ->with('failed', $message);
        }

        return parent::render($request, $exception);
    }

    /**
     * Detect CSRF / 419 failures from TokenMismatchException or HttpException 419.
     */
    protected function isCsrfMismatch(Throwable $exception): bool
    {
        if ($exception instanceof TokenMismatchException) {
            return true;
        }

        return $exception instanceof HttpExceptionInterface
            && (int) $exception->getStatusCode() === 419;
    }

    /**
     * Prefer the form referrer; otherwise fall back to a safe GET target
     * (login route or current path) without redirecting back into the POST.
     */
    protected function csrfMismatchRedirectUrl($request): string
    {
        $currentPath = '/' . ltrim($request->path(), '/');
        if ($currentPath === '//') {
            $currentPath = '/';
        }

        $referer = $request->headers->get('referer');
        if (is_string($referer) && $referer !== '') {
            $refererPath = parse_url($referer, PHP_URL_PATH);
            if (is_string($refererPath) && $refererPath !== '' && $refererPath !== $currentPath) {
                return $referer;
            }
        }

        if ($request->is('admin/*') || $request->is('admin/login') || $request->is('password/*')) {
            return route('login');
        }

        if ($request->is('log_inData') || $request->is('login') || $request->is('sign_upData') || $request->is('signup') || $request->is('forgot_password') || $request->is('change_password') || $request->is('forgot_otpverify')) {
            return route('sign_in');
        }

        // Safe GET of the same path when it is not the failing POST itself.
        if (!$request->isMethod('post')) {
            return url($currentPath);
        }

        return route('sign_in');
    }
}
