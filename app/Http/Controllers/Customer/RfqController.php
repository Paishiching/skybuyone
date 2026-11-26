<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Rfq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RfqController extends Controller
{
    private const PAYMENT_METHODS = [
        'Cash on Delivery',
        'Bank Transfer',
        'bKash',
        'Nagad',
        'Rocket',
        'Other',
    ];

    public function draft(Request $request)
    {
        $data = $request->validate([
            'product_name' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $apiKey = config('services.openai.key');
        if (! $apiKey) {
            return response()->json(['message' => 'AI writing is not configured yet. Please contact the store administrator.'], 503);
        }

        try {
            $response = Http::withToken($apiKey)->acceptJson()->timeout(30)->post(config('services.openai.responses_url'), [
                'model' => config('services.openai.model', 'gpt-6-astra'),
                'instructions' => 'Write a concise, professional buyer enquiry or sourcing requirement for a Bangladesh ecommerce marketplace. Use the same language as the customer notes where possible. Do not invent technical specifications, quantities, prices, deadlines, or certifications. If notes are brief, phrase them as a clear question to the supplier. Output only the editable enquiry text.',
                'input' => "Product: {$data['product_name']}\nCustomer notes: ".($data['notes'] ?? 'No extra notes provided.'),
                'max_output_tokens' => 450,
                'store' => false,
            ]);

            if (! $response->successful()) {
                Log::warning('AI RFQ draft request failed', ['status' => $response->status()]);
                return response()->json(['message' => 'The AI writer is temporarily unavailable. Please try again shortly.'], 503);
            }

            $text = collect($response->json('output', []))
                ->flatMap(fn ($item) => $item['content'] ?? [])
                ->where('type', 'output_text')
                ->pluck('text')
                ->implode("\n");

            if (trim($text) === '') {
                return response()->json(['message' => 'The AI could not draft this request. Please add a few details and try again.'], 502);
            }

            return response()->json(['draft' => trim($text)]);
        } catch (\Throwable $exception) {
            Log::warning('AI RFQ draft request error', ['message' => $exception->getMessage()]);
            return response()->json(['message' => 'The AI writer is temporarily unavailable. Please try again shortly.'], 503);
        }
    }

    public function index()
    {
        $rfqs = Rfq::where('user_id', auth()->id())
            ->withCount('quotes')
            ->with('products')
            ->latest()
            ->paginate(10);

        return view('customer.rfqs.index', compact('rfqs'));
    }

    public function create()
    {
        $products = Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku'])
            ->mapWithKeys(fn (Product $product) => [
                $product->id => $product->name.($product->sku ? ' — '.$product->sku : ''),
            ]);

        $requestedProduct = request('product');
        $selectedProduct = is_numeric($requestedProduct) ? (int) $requestedProduct : null;

        return view('customer.rfqs.create', [
            'products' => $products,
            'paymentMethods' => self::PAYMENT_METHODS,
            'selectedProduct' => $selectedProduct,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'products' => ['required', 'array', 'min:1', 'max:20'],
            'products.*.mode' => ['required', 'in:select,custom'],
            'products.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'products.*.custom_name' => ['nullable', 'string', 'max:180'],
            'products.*.quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'products.*.expected_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'requirements' => ['required', 'string', 'max:8000'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'same_whatsapp' => ['required', 'boolean'],
            'customer_whatsapp' => [
                'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/',
                Rule::requiredIf(! $request->boolean('same_whatsapp')),
            ],
            'customer_email' => ['required', 'email', 'max:150'],
            'payment_method' => ['required', 'string', Rule::in(self::PAYMENT_METHODS)],
            'attachments' => ['nullable', 'array', 'max:4'],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'share_business_card' => ['accepted'],
            'agree_rules' => ['accepted'],
        ]);

        $rowErrors = [];
        foreach ($data['products'] as $index => $row) {
            if ($row['mode'] === 'select' && empty($row['product_id'])) {
                $rowErrors["products.{$index}.product_id"] = 'Please select a product from the list.';
            }
            if ($row['mode'] === 'custom' && trim((string) ($row['custom_name'] ?? '')) === '') {
                $rowErrors["products.{$index}.custom_name"] = 'Please type the product name.';
            }
        }

        $selectedIds = collect($data['products'])
            ->where('mode', 'select')
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        $customNames = collect($data['products'])
            ->where('mode', 'custom')
            ->pluck('custom_name')
            ->map(fn ($name) => strtolower(trim((string) $name)))
            ->filter();

        if ($selectedIds->duplicates()->isNotEmpty() || $customNames->duplicates()->isNotEmpty()) {
            $rowErrors['products'] = 'The same product cannot be added twice. Please remove the duplicate row.';
        }

        if ($rowErrors !== []) {
            return back()->withErrors($rowErrors)->withInput();
        }

        $catalog = Product::whereIn('id', $selectedIds)->get()->keyBy('id');

        $productRows = collect($data['products'])->values()->map(function (array $row, int $index) use ($catalog) {
            $isCustom = $row['mode'] === 'custom';
            $productId = $isCustom ? null : (int) $row['product_id'];

            return [
                'product_id' => $productId,
                'name' => $isCustom
                    ? trim((string) $row['custom_name'])
                    : ($catalog->get($productId)?->name ?: 'Product #'.$productId),
                'quantity' => (int) $row['quantity'],
                'expected_price' => ($row['expected_price'] ?? '') === '' ? null : $row['expected_price'],
                'sort_order' => $index,
            ];
        })->all();

        $paths = collect($request->file('attachments', []))
            ->map(fn ($file) => $file->store('rfqs', 'public'))->all();

        $rfq = Rfq::create([
            'user_id' => auth()->id(),
            'product_name' => $productRows[0]['name'],
            'requirements' => $data['requirements'],
            'attachments' => $paths,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_whatsapp' => $request->boolean('same_whatsapp')
                ? $data['customer_phone']
                : $data['customer_whatsapp'],
            'customer_email' => $data['customer_email'],
            'payment_method' => $data['payment_method'],
            'quantity' => collect($productRows)->sum('quantity'),
            'unit' => null,
            'share_business_card' => true,
        ]);

        $rfq->products()->createMany($productRows);

        return redirect()->route('customer.rfqs.show', $rfq)
            ->with('success', 'Your sourcing request has been shared with suppliers.');
    }

    public function show(Rfq $rfq)
    {
        abort_unless($rfq->user_id === auth()->id(), 403);

        $rfq->load(['products', 'quotes.supplier']);

        return view('customer.rfqs.show', compact('rfq'));
    }
}
