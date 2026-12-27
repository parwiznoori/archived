<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\LoginSecurityService;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $guard = 'user';

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/noticeboard';

    public function __construct(
        private readonly LoginSecurityService $loginSecurity
    ) {
        $this->middleware('guest')->except('logout');
        $this->middleware('security.login.rate')->only('login');
    }

    public function showLoginForm()
    {
        return view('auth.login', ['guard' => $this->guard]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|max:1024',
        ]);

        $result = $this->loginSecurity->attempt(
            $request,
            $validated['email'],
            $validated['password'],
            $request->boolean('remember')
        );

        if (! $result['success']) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => $result['message'] ?? __('auth.failed')]);
        }

        if ($result['user']->canViewArchiveUserActivityReport()) {
            $request->session()->forget('url.intended');

            return redirect()->route('archiveuser_activity_report');
        }

        return redirect()->intended($this->redirectTo);
    }

    protected function guard()
    {
        return auth()->guard($this->guard);
    }
}
