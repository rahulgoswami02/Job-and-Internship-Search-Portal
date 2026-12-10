<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    private const PAGES = [
        'settings' => ['title' => 'Account settings', 'intro' => 'Manage your account details and keep your profile up to date.', 'action' => 'Edit your profile', 'route' => 'profile.edit'],
        'matching' => ['title' => 'Matching data', 'intro' => 'Your skills, education, and location help surface relevant jobs.', 'action' => 'Update matching details', 'route' => 'profile.edit'],
        'help' => ['title' => 'Help center', 'intro' => 'Update your profile, browse jobs, or contact the company that posted an opportunity.', 'action' => 'Browse jobs', 'route' => 'jobs.index'],
        'privacy' => ['title' => 'Privacy center', 'intro' => 'Your profile and application information supports your job search. Review and edit your account information at any time.', 'action' => 'Review profile data', 'route' => 'profile.edit'],
        'language' => ['title' => 'Country and language', 'intro' => 'Choose your preferred country and language for this browsing session.', 'action' => 'Save preference', 'route' => null],
    ];

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        abort_unless(isset(self::PAGES[$slug]), 404);
        if ($slug === 'language' && $request->isMethod('post')) {
            $data = $request->validate(['country' => ['required', 'string', 'size:2'], 'language' => ['required', 'string', 'max:8']]);
            $request->session()->put(['site_country' => $data['country'], 'site_language' => $data['language']]);

            return redirect()->route('account.show', $slug)->with('success', 'Your browsing preference has been saved.');
        }

        return view('account.show', [
            'page' => self::PAGES[$slug],
            'slug' => $slug,
            'country' => $request->session()->get('site_country', 'IN'),
            'language' => $request->session()->get('site_language', 'en'),
        ]);
    }
}
