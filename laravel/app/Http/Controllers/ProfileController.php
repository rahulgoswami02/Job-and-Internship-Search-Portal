<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['profile' => $request->user()->profile]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->profile;
        $rules = [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'full_name' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string'],
            'skills' => ['nullable', 'string'],
            'education' => ['nullable', 'string', 'max:180'],
            'experience' => ['nullable', 'string'],
            'projects' => ['nullable', 'string'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ];
        if ($request->user()->role === 'company') {
            $rules += [
                'company_name' => ['nullable', 'string', 'max:160'],
                'website' => ['nullable', 'url', 'max:255'],
                'ceo_name' => ['nullable', 'string', 'max:160'],
                'ceo_approval_rating' => ['nullable', 'integer', 'between:0,100'],
                'founded_year' => ['nullable', 'integer', 'between:1800,'.now()->year],
                'company_size' => ['nullable', 'string', 'max:120'],
                'annual_revenue' => ['nullable', 'string', 'max:120'],
                'industry' => ['nullable', 'string', 'max:160'],
                'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ];
        }
        $data = $request->validate($rules);
        unset($data['resume']);
        if ($request->hasFile('resume')) {
            if ($profile->resume_path) {
                Storage::disk('public')->delete($profile->resume_path);
            }
            $data['resume_path'] = $request->file('resume')->store('resumes', 'public');
        }
        unset($data['company_logo']);
        if ($request->user()->role === 'company' && $request->hasFile('company_logo')) {
            if ($profile->company_logo_path) {
                Storage::disk('public')->delete($profile->company_logo_path);
            }
            $data['company_logo_path'] = $request->file('company_logo')->store('company-logos', 'public');
        }
        $request->user()->update(['email' => $data['email']]);
        unset($data['email']);
        $profile->update($data);

        return redirect()->route('profile.edit')->with('success', 'Profile updated.');
    }

    public function resume(Request $request): View
    {
        $profile = $request->user()->profile;
        $sections = [
            'Contact details' => (bool) ($profile->full_name && $request->user()->email && $profile->phone && $profile->location),
            'Professional headline' => (bool) $profile->headline,
            'Summary' => (bool) $profile->summary,
            'Education' => (bool) $profile->education,
            'Experience' => (bool) $profile->experience,
            'Skills' => (bool) $profile->skills,
            'Projects' => (bool) $profile->projects,
        ];

        return view('profile.resume', [
            'profile' => $profile,
            'sections' => $sections,
            'completion' => (int) round(count(array_filter($sections)) * 100 / count($sections)),
        ]);
    }
}
