<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\Service;
use App\Services\MicrositeMediaService;
use App\Support\MicrositeExtras;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MicrositeController extends Controller
{
    private const RESERVED = ['admin', 'account', 'api', 'business', 'category', 'login', 'register', 'search', 'support', 'www'];

    public function index(Business $business): View
    {
        return view('business.microsite.index', [
            'business' => $business->load(['services', 'products', 'primaryCategory']),
            'extras' => MicrositeExtras::for($business),
            // The saved offer, even when it has ended, so the owner can bring it back.
            'offer' => $business->microsite_settings['offer'] ?? [],
        ]);
    }

    public function updateSettings(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['microsite_slug' => ['nullable', 'alpha_dash', 'min:3', 'max:100'], 'upi_id' => ['nullable', 'regex:/^[\w.\-]{2,256}@[\w.\-]{2,64}$/'], 'upi_display_name' => ['nullable', 'string', 'max:120'], 'digital_card_enabled' => ['nullable', 'boolean']]);
        if (! empty($data['microsite_slug'])) {
            $slug = Str::lower($data['microsite_slug']);
            abort_if(in_array($slug, self::RESERVED, true), 422, 'That microsite slug is reserved.');
            abort_if(Business::withTrashed()->where('microsite_slug', $slug)->where('id', '!=', $business->id)->exists(), 422, 'That microsite slug is already in use.');
            $data['microsite_slug'] = $slug;
        }
        $business->forceFill($data)->save();
        return back()->with('status', 'Premium microsite settings updated.');
    }

    public function updateExtras(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in(array_keys(MicrositeExtras::THEMES))],
            'offer_title' => ['nullable', 'required_with:offer_details,offer_ends_on', 'string', 'max:80'],
            'offer_details' => ['nullable', 'string', 'max:200'],
            'offer_ends_on' => ['nullable', 'date_format:Y-m-d'],
            'highlights' => ['nullable', 'array', 'max:'.MicrositeExtras::MAX_HIGHLIGHTS],
            'highlights.*' => ['nullable', 'string', 'max:80'],
            'faqs' => ['nullable', 'array', 'max:'.MicrositeExtras::MAX_FAQS],
            'faqs.*.question' => ['nullable', 'required_with:faqs.*.answer', 'string', 'max:150'],
            'faqs.*.answer' => ['nullable', 'required_with:faqs.*.question', 'string', 'max:600'],
            'socials' => ['nullable', 'array:'.implode(',', array_keys(MicrositeExtras::SOCIALS))],
            'socials.*' => ['nullable', 'url:https', 'max:255'],
        ], [
            'offer_title.required_with' => 'Give your offer a title.',
            'faqs.*.question.required_with' => 'Every answer needs a question.',
            'faqs.*.answer.required_with' => 'Every question needs an answer.',
            'socials.*.url' => 'Social links must start with https://',
        ]);

        $this->saveSettings($business, [
            'theme' => $data['theme'],
            'offer' => empty($data['offer_title']) ? null : ['title' => $data['offer_title'], 'details' => $data['offer_details'] ?? null, 'ends_on' => $data['offer_ends_on'] ?? null],
            'highlights' => array_values(array_filter($data['highlights'] ?? [])),
            'faqs' => array_values(array_filter($data['faqs'] ?? [], fn (array $faq) => ! empty($faq['question']))),
            'socials' => array_filter($data['socials'] ?? []),
        ]);

        return back()->with('status', 'Your page has been updated.');
    }

    public function storePhotos(Request $request, Business $business): RedirectResponse
    {
        $current = $business->microsite_settings['photos'] ?? [];
        $request->validate([
            'photos' => ['required', 'array', 'max:'.(MicrositeExtras::MAX_PHOTOS - count($current))],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=200,min_height=200', 'max:4096'],
        ], ['photos.max' => 'You can have up to '.MicrositeExtras::MAX_PHOTOS.' photos. Remove one to add another.']);

        $added = array_map(fn ($file) => $file->store('businesses/'.$business->id.'/gallery', 'public'), array_values($request->file('photos')));
        $this->saveSettings($business, ['photos' => [...$current, ...$added]]);

        return back()->with('status', 'Photos added to your page.');
    }

    public function destroyPhoto(Business $business, string $photo): RedirectResponse
    {
        $photos = $business->microsite_settings['photos'] ?? [];
        $path = collect($photos)->first(fn (string $path) => basename($path) === $photo);
        abort_unless($path, 404);
        $this->saveSettings($business, ['photos' => array_values(array_diff($photos, [$path]))]);
        Storage::disk('public')->delete($path);

        return back()->with('status', 'Photo removed.');
    }

    private function saveSettings(Business $business, array $changes): void
    {
        $business->forceFill(['microsite_settings' => array_merge($business->microsite_settings ?? [], $changes)])->save();
    }

    public function storeService(Request $request, Business $business, MicrositeMediaService $media): RedirectResponse
    {
        $data = $this->serviceData($request); $data['business_id'] = $business->id; $data['slug'] = $this->uniqueChildSlug(Service::class, $business, $data['name']);
        if ($request->hasFile('image')) { $this->ensureMediaQuota($business); $data = array_merge($data, $this->mediaFields($media->store($request->file('image'), 'businesses/'.$business->id.'/services'))); }
        Service::create($data); return back()->with('status', 'Service added to your microsite.');
    }

    public function updateService(Request $request, Business $business, Service $service, MicrositeMediaService $media): RedirectResponse
    {
        $this->child($business, $service); $data = $this->serviceData($request);
        if ($request->hasFile('image')) { $this->ensureMediaQuota($business); $data = array_merge($data, $this->mediaFields($media->store($request->file('image'), 'businesses/'.$business->id.'/services'))); }
        $service->update($data); return back()->with('status', 'Service updated.');
    }

    public function destroyService(Business $business, Service $service): RedirectResponse { $this->child($business, $service); $service->delete(); return back()->with('status', 'Service removed.'); }

    public function storeProduct(Request $request, Business $business, MicrositeMediaService $media): RedirectResponse
    {
        $data = $this->productData($request); $data['business_id'] = $business->id; $data['slug'] = $this->uniqueChildSlug(Product::class, $business, $data['name']);
        if ($request->hasFile('image')) { $this->ensureMediaQuota($business); $data = array_merge($data, $this->mediaFields($media->store($request->file('image'), 'businesses/'.$business->id.'/products'))); }
        if ($request->hasFile('gallery')) { $this->ensureMediaQuota($business, count($request->file('gallery'))); $data['gallery_paths'] = collect($request->file('gallery'))->map(fn ($file) => $media->store($file, 'businesses/'.$business->id.'/products')['path'])->all(); }
        Product::create($data); return back()->with('status', 'Product added to your catalog.');
    }

    public function updateProduct(Request $request, Business $business, Product $product, MicrositeMediaService $media): RedirectResponse
    {
        $this->child($business, $product); $data = $this->productData($request);
        if ($request->hasFile('image')) { $this->ensureMediaQuota($business); $data = array_merge($data, $this->mediaFields($media->store($request->file('image'), 'businesses/'.$business->id.'/products'))); }
        if ($request->hasFile('gallery')) { $this->ensureMediaQuota($business, count($request->file('gallery'))); $data['gallery_paths'] = collect($request->file('gallery'))->map(fn ($file) => $media->store($file, 'businesses/'.$business->id.'/products')['path'])->all(); }
        $product->update($data); return back()->with('status', 'Product updated.');
    }

    public function destroyProduct(Business $business, Product $product): RedirectResponse { $this->child($business, $product); $product->delete(); return back()->with('status', 'Product removed.'); }

    private function serviceData(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'short_description' => ['nullable', 'string', 'max:500'], 'description' => ['nullable', 'string'], 'price_rupees' => ['nullable', 'integer', 'min:0'], 'price_type' => ['required', 'in:fixed,starting_from,hourly,on_request'], 'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'], 'is_available' => ['nullable', 'boolean'], 'is_featured' => ['nullable', 'boolean'], 'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=200,min_height=200', 'max:4096']]);
        $data['price_paise'] = array_key_exists('price_rupees', $data) && $data['price_rupees'] !== null ? $data['price_rupees'] * 100 : null; unset($data['price_rupees'], $data['image']); return $data;
    }

    private function productData(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'sku' => ['nullable', 'string', 'max:80'], 'short_description' => ['nullable', 'string', 'max:500'], 'description' => ['nullable', 'string'], 'price_rupees' => ['required', 'integer', 'min:0'], 'sale_price_rupees' => ['nullable', 'integer', 'min:0', 'lte:price_rupees'], 'unit' => ['nullable', 'string', 'max:40'], 'is_available' => ['nullable', 'boolean'], 'is_featured' => ['nullable', 'boolean'], 'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=200,min_height=200', 'max:4096'], 'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=200,min_height=200', 'max:4096']]);
        $data['price_paise'] = $data['price_rupees'] * 100; $data['compare_at_price_paise'] = isset($data['sale_price_rupees']) ? $data['sale_price_rupees'] * 100 : null; unset($data['price_rupees'], $data['sale_price_rupees'], $data['image'], $data['gallery']); return $data;
    }

    private function mediaFields(array $media): array { return ['image_path' => $media['path'], 'thumbnail_path' => $media['thumbnail_path']]; }
    private function ensureMediaQuota(Business $business, int $incoming = 1): void { $used = $business->services()->whereNotNull('image_path')->count() + $business->products()->whereNotNull('image_path')->count(); abort_if($used + $incoming > (int) config('helpconnect.media.max_files_per_business', 200), 422, 'This business has reached its media upload quota.'); }
    private function child(Business $business, object $child): void { abort_unless((int) $child->business_id === (int) $business->id, 404); }
    private function uniqueChildSlug(string $class, Business $business, string $name): string { $base = Str::slug($name) ?: 'item'; $slug = $base; $counter = 2; while ($class::withTrashed()->where('business_id', $business->id)->where('slug', $slug)->exists()) $slug = $base.'-'.$counter++; return $slug; }
}
