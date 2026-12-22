<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
class AuthController extends Controller
{
    public function showLogin(): View { return view('admin.login'); }
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        if (!Auth::attempt($data, $request->boolean('remember')) || !Auth::user()->isStaff()) {
            Auth::logout();
            return back()->withErrors(['email'=>'Email, password, atau hak akses staf tidak sesuai.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('success','Anda telah keluar.');
    }
}
