<?php

namespace App\Http\Controllers;

use App\Mail\SupportRequestMail;
use App\Models\SupportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SupportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254'],
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        SupportRequest::create($data);

        Mail::to(config('app.support_email'))->send(new SupportRequestMail(
            $data['name'],
            $data['email'],
            $data['subject'],
            $data['message'],
        ));

        return redirect()->route('support')->with('status', __('ui.support_sent'));
    }
}
