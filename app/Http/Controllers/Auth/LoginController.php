<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use App\Models\UserDetails;

use function PHPSTORM_META\elementType;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }
    protected function credentials(Request $request)
    {
        return [
            $this->username() => $request->{$this->username()},
            'password' => $request->password,
            'active' => 1,
        ];
    }
    protected function authenticated(Request $request, $user)
    {
        $ip = request()->ip();
        $url = "http://ip-api.com/json/$ip";

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            \Log::error('cURL Error: ' . curl_error($ch));
            $timezone = 'UTC';
        } else {
            $data = json_decode($response, true);
            if (isset($data['status']) && $data['status'] == 'success') {
                $timezone = $data['timezone'];
            } else {
                $timezone = 'UTC';
            }
        }

        curl_close($ch);

        UserDetails::updateOrCreate(
            ['user_id' => $user->id],
            ['timezone' => $timezone]
        );

        // if ($user->id == 1) {
        //    return redirect('/systemadmin-dashboard');
        // } elseif ($user->hasRole('Super Admin')) {
        //     return redirect('/home');
        // } elseif ($user->hasRole('Admin')) {
        //     return redirect('/home');
        // } elseif ($user->can('user dashboard')) {
        //     return redirect('/user-dashboard');
        // } else {
        //     return redirect('/');
        // }

    }
}
