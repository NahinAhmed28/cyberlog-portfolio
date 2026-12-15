<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'service' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'website' => ['nullable', 'size:0'],
        ]);
        unset($data['website']);
        $origin = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH);
        $data['page_url'] = url($origin && str_starts_with($origin, '/') ? $origin : '/contact');
        // Messages are kept for the team in Admin > Inquiries; no email is sent.
        try {
            Inquiry::query()->create($data);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->with('contact_error', 'We could not save your message. Please try again shortly.');
        }

        return back()->with('contact_status', content('page_contact', 'success_message'));
    }
}
