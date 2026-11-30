<?php

namespace App\Http\Controllers;

use App\Models\ContactSubmission;
use App\Models\NewsletterSubscription;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function contact(Request $request, CatalogService $catalog): RedirectResponse
    {
        abort_if($catalog->isPreview(), 405);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ]);
        ContactSubmission::create(array_intersect_key($data, array_flip(['name', 'email', 'message'])));
        return to_route('contact')->with('status', 'Your enquiry has been saved for the Sasthika team.');
    }

    public function newsletter(Request $request, CatalogService $catalog): RedirectResponse
    {
        abort_if($catalog->isPreview(), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:254'], 'consent' => ['accepted']]);
        NewsletterSubscription::firstOrCreate(['email' => mb_strtolower($data['email'])], ['subscribed_at' => now()]);
        // Same response whether already registered or newly added.
        return back()->with('status', 'Your newsletter request has been recorded. Contact us to unsubscribe.');
    }
}
