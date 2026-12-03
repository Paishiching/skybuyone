<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function storeQuestion(Request $request, Product $product)
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $product->questions()->create([
            'user_id' => $request->user()?->id,
            'question' => $validated['question'],
        ]);

        return redirect()->route('products.details', $product->slug)
            ->with('question_success', 'Your question has been submitted.')
            ->withFragment('sec-questions');
    }

    public function show(Request $request, Product $product)
    {
        $embedPreview = $request->boolean('preview');

        $product->load([
            'category', 'subCategory', 'brand', 'vendor',
            'productImages', 'colorValues', 'sizeValues',
            'productVariants',
            'productSpecifications', 'productEmiPlans', 'questions.user',
        ]);
        $product->load(['reviews' => fn ($query) => $query->where('status', 'approved')->latest()]);

        // "You Might Also Like" — একই category থেকে random কিছু প্রোডাক্ট, বর্তমানটা বাদ দিয়ে
        $relatedProducts = Product::with(['productImages'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->active()
            // Avoid ORDER BY RAND() on a large catalog; keep the related list index-friendly.
            ->latest('id')
            ->limit(8)
            ->get();

        // "Other Products In The Same Category" — একই category, latest অনুযায়ী
        $sameCategoryProducts = Product::with(['productImages'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->active()
            ->latest('id')
            ->limit(16)
            ->get();

        return view('frontend.products.show', compact(
            'product', 'relatedProducts', 'sameCategoryProducts', 'embedPreview'
        ));
    }
}
