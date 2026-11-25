<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class PasswordResetController extends Controller
{
    public function request(){return view('auth.password-request');}
    public function email(Request $r){$r->validate(['email'=>'required|email']);$status=Password::sendResetLink($r->only('email'));return $status===Password::RESET_LINK_SENT?back()->with('status',$this->statusMessage($status)):back()->withErrors(['email'=>$this->statusMessage($status)]);}
    public function resetForm(string $token){return view('auth.password-reset',['token'=>$token,'email'=>request('email')]);}
    public function update(Request $r){$d=$r->validate(['token'=>'required','email'=>'required|email','password'=>'required|confirmed|min:8']);$status=Password::reset($d,function(User $u,string $password){$u->forceFill(['password'=>Hash::make($password)])->save();});return $status===Password::PASSWORD_RESET?redirect()->route('login')->with('status',$this->statusMessage($status)):back()->withErrors(['email'=>$this->statusMessage($status)]);}

    private function statusMessage(string $status): string
    {
        return match ($status) {
            Password::RESET_LINK_SENT => __('ui.password_reset_link_sent'),
            Password::RESET_THROTTLED => __('ui.password_reset_link_throttled'),
            Password::PASSWORD_RESET => __('ui.password_reset_success'),
            Password::INVALID_USER => __('ui.password_reset_user_not_found'),
            Password::INVALID_TOKEN => __('ui.password_reset_token_invalid'),
            default => __('ui.password_reset_failed'),
        };
    }
}
