<?php

namespace App\View;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\View\Component;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page Blade view as an OOP class.
 * Controllers return `new SomePage(...)` instead of `view(...)`.
 */
abstract class Page extends Component implements Responsable
{
    public function toResponse($request): Response
    {
        return response($this->toView()->render(), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function toView(): ViewContract
    {
        $view = $this->resolveView();
        $data = $this->data();

        if ($view instanceof ViewContract) {
            return $view->with($data);
        }

        if ($view instanceof Htmlable) {
            throw new RuntimeException(static::class.' must render a Blade view, not raw HTML.');
        }

        return view($view, $data);
    }

    protected function ignoredMethods()
    {
        return array_merge(parent::ignoredMethods(), [
            'toResponse',
            'toView',
        ]);
    }
}
