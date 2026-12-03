<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The home page sends signed-out visitors to the sign-in page.
     */
    public function test_the_application_sends_guests_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    /**
     * An expired page (stale CSRF token) reloads the sign-in page instead of
     * showing the "419 Page Expired" screen.
     */
    public function test_an_expired_page_redirects_to_the_login_page(): void
    {
        $request = Request::create('/requests', 'POST');
        $request->headers->set('Accept', 'text/html');

        $response = $this->app[ExceptionHandler::class]->render($request, new TokenMismatchException);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
    }
}
