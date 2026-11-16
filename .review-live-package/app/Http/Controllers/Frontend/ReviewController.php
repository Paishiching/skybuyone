<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::latest()->paginate(20);

        return view('frontend.index', compact('reviews'));
    }

    public function create()
    {
        return view('frontend.create');
    }

    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'comment' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        Review::create([
            'product_id' => $product->id,
            'customer_id' => auth()->user()?->customer?->id,
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'status' => 'approved',
        ]);

        return redirect()->route('products.details', $product->slug)
            ->with('success', 'Thank you! Your review has been submitted.')
            ->withFragment('sec-reviews');
    }

    public function show(Review $review)
    {
        return view('frontend.show', compact('review'));
    }

    public function edit(Review $review)
    {
        return view('frontend.edit', compact('review'));
    }

    public function update(Request $request, Review $review)
    {
        $validated = $request->validate([
            // TODO: add validation rules for Review
        ]);

        $review->update($validated);

        return redirect()->route('frontend.index')->with('success', 'Review updated successfully.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return redirect()->route('frontend.index')->with('success', 'Review deleted successfully.');
    }
}
