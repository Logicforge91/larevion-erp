<?php

namespace App\Http\Controllers;

use App\Support\MarketplaceNavigation;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceNavigation $navigation)
    {
    }

    public static function screens(): array
    {
        return [
            'catalogue', 'categories', 'products', 'product-details', 'vendor-storefront', 'wishlist',
            'cart', 'checkout', 'payment-confirmation', 'orders', 'order-tracking', 'returns', 'invoices', 'support',
        ];
    }

    public function index(): View
    {
        return $this->render('home');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $screens = $this->catalog();
        abort_unless(isset($screens[$screen]), 404);

        return view('marketplace.index', [
            'screen' => $screen,
            'screenConfig' => $screens[$screen],
            'navigationGroups' => $this->navigation->groups(),
            'products' => $this->products(),
            'categories' => $this->categories(),
            'storeCategories' => $this->storeCategories(),
            'sampleProducts' => $this->sampleProducts(),
            'orders' => $this->orders(),
            'cartItems' => $this->cartItems(),
            'vendor' => $this->vendor(),
            'stats' => $this->stats(),
        ]);
    }

    private function catalog(): array
    {
        return [
            'home' => $this->screen('School Store', 'home', 'School-approved books, uniforms and stationery.'),
            'catalogue' => $this->screen('School-specific product catalogue', 'catalogue', 'Browse products curated for Northbridge Academy and its active branches.'),
            'categories' => $this->screen('Category listing', 'categories', 'Explore learning, stationery, uniforms and school essentials by category.'),
            'products' => $this->screen('Product listing', 'products', 'Compare products with filters for category, vendor, price and availability.'),
            'product-details' => $this->screen('Product details', 'product-detail', 'Review product information, school eligibility, delivery and vendor policies.'),
            'vendor-storefront' => $this->screen('Vendor storefront', 'vendor', 'Explore the complete catalogue and service profile for a trusted marketplace vendor.'),
            'wishlist' => $this->screen('Wishlist', 'wishlist', 'Save products for later and keep your school purchase planning in one place.'),
            'cart' => $this->screen('Shopping cart', 'cart', 'Review selected products, quantities, delivery branches and order totals.'),
            'checkout' => $this->screen('Checkout', 'checkout', 'Confirm delivery details, billing information and payment method.'),
            'payment-confirmation' => $this->screen('Payment confirmation', 'confirmation', 'Your school marketplace payment and order request have been received.'),
            'orders' => $this->screen('My orders', 'orders', 'View recent school purchases, order status and downloadable documents.'),
            'order-tracking' => $this->screen('Order tracking', 'tracking', 'Follow fulfilment milestones from vendor confirmation to school delivery.'),
            'returns' => $this->screen('Return and refund requests', 'returns', 'Create a return or refund request and monitor approval progress.'),
            'invoices' => $this->screen('Invoice download', 'invoices', 'Download itemized tax invoices for school finance and procurement records.'),
            'support' => $this->screen('Customer support', 'support', 'Get help with products, payments, delivery, returns and marketplace access.'),
        ];
    }

    private function screen(string $title, string $kind, string $description): array
    {
        return compact('title', 'kind', 'description');
    }

    private function stats(): array
    {
        return [
            ['value' => '84', 'label' => 'School-ready products', 'hint' => 'Curated for your classes', 'tone' => 'purple'],
            ['value' => '12', 'label' => 'Active vendors', 'hint' => 'Verified school partners', 'tone' => 'blue'],
            ['value' => '3', 'label' => 'Delivery branches', 'hint' => 'Northbridge locations', 'tone' => 'green'],
            ['value' => '2', 'label' => 'Orders in progress', 'hint' => 'Track fulfilment status', 'tone' => 'orange'],
        ];
    }

    private function categories(): array
    {
        return [
            ['name' => 'Books & learning', 'count' => '42 products', 'description' => 'Textbooks, workbooks and reference materials', 'icon' => 'book', 'tone' => 'purple'],
            ['name' => 'Stationery', 'count' => '28 products', 'description' => 'Classroom supplies and student essentials', 'icon' => 'report', 'tone' => 'blue'],
            ['name' => 'Science & STEM', 'count' => '18 products', 'description' => 'Kits, models and practical learning tools', 'icon' => 'chart', 'tone' => 'green'],
            ['name' => 'Uniforms', 'count' => '16 products', 'description' => 'Daily wear, sportswear and accessories', 'icon' => 'users', 'tone' => 'orange'],
            ['name' => 'Technology', 'count' => '12 products', 'description' => 'Devices, peripherals and digital resources', 'icon' => 'settings', 'tone' => 'purple'],
            ['name' => 'School supplies', 'count' => '24 products', 'description' => 'Office, activity and campus supplies', 'icon' => 'store', 'tone' => 'blue'],
        ];
    }

    private function storeCategories(): array
    {
        return [
            ['name' => 'Books', 'count' => '12 school-approved picks', 'icon' => 'book', 'tone' => 'purple'],
            ['name' => 'Uniforms', 'count' => '8 styles and sizes', 'icon' => 'users', 'tone' => 'blue'],
            ['name' => 'Stationery', 'count' => '24 classroom essentials', 'icon' => 'report', 'tone' => 'green'],
            ['name' => 'Bags', 'count' => '10 everyday options', 'icon' => 'store', 'tone' => 'orange'],
        ];
    }

    private function sampleProducts(): array
    {
        return [
            ['name' => 'Textbook bundle', 'price' => '₹1,499', 'detail' => 'Class 10 essentials', 'vendor' => 'Sample school store', 'imageTone' => 'purple', 'tag' => 'Sample product'],
            ['name' => 'School uniform', 'price' => '₹899', 'detail' => 'Daily wear · All sizes', 'vendor' => 'Sample school store', 'imageTone' => 'blue', 'tag' => 'Sample product'],
            ['name' => 'Stationery kit', 'price' => '₹399', 'detail' => 'Ready for every class', 'vendor' => 'Sample school store', 'imageTone' => 'green', 'tag' => 'Sample product'],
            ['name' => 'School backpack', 'price' => '₹749', 'detail' => 'Durable everyday carry', 'vendor' => 'Sample school store', 'imageTone' => 'orange', 'tag' => 'Sample product'],
        ];
    }

    private function products(): array
    {
        return [
            ['name' => 'Grade 10 Physics Kit', 'category' => 'Science & STEM', 'vendor' => 'LearnWell Supplies', 'price' => '₹2,400', 'regular' => '₹2,800', 'rating' => '4.9', 'reviews' => '28 reviews', 'sku' => 'PHY-KIT-010', 'availability' => 'In stock', 'imageTone' => 'purple', 'tag' => 'School pick'],
            ['name' => 'A4 Ruled Notebook Pack', 'category' => 'Stationery', 'vendor' => 'Campus Cart', 'price' => '₹420', 'regular' => '₹480', 'rating' => '4.8', 'reviews' => '64 reviews', 'sku' => 'NOTE-A4-020', 'availability' => 'In stock', 'imageTone' => 'blue', 'tag' => 'Best seller'],
            ['name' => 'Senior School Backpack', 'category' => 'School supplies', 'vendor' => 'EduGear Partners', 'price' => '₹1,850', 'regular' => '₹2,100', 'rating' => '4.7', 'reviews' => '19 reviews', 'sku' => 'BAG-SEN-014', 'availability' => 'Only 8 left', 'imageTone' => 'green', 'tag' => 'New'],
            ['name' => 'Mathematics Workbook Set', 'category' => 'Books & learning', 'vendor' => 'LearnWell Supplies', 'price' => '₹780', 'regular' => '₹900', 'rating' => '4.9', 'reviews' => '41 reviews', 'sku' => 'MATH-WB-010', 'availability' => 'In stock', 'imageTone' => 'orange', 'tag' => 'Curriculum aligned'],
            ['name' => 'House Sports T-shirt', 'category' => 'Uniforms', 'vendor' => 'Active Campus', 'price' => '₹650', 'regular' => '₹750', 'rating' => '4.6', 'reviews' => '12 reviews', 'sku' => 'SPORT-TEE-04', 'availability' => 'In stock', 'imageTone' => 'blue', 'tag' => 'School uniform'],
            ['name' => 'Classroom Robotics Starter Kit', 'category' => 'Science & STEM', 'vendor' => 'FutureLab Works', 'price' => '₹4,200', 'regular' => '₹4,800', 'rating' => '4.8', 'reviews' => '16 reviews', 'sku' => 'ROBO-START-01', 'availability' => 'Pre-order', 'imageTone' => 'purple', 'tag' => 'STEM choice'],
        ];
    }

    private function vendor(): array
    {
        return ['name' => 'LearnWell Supplies', 'initials' => 'LS', 'rating' => '4.9', 'reviews' => '128', 'products' => '42', 'schools' => '18', 'response' => 'Under 2 hours', 'description' => 'Trusted supplier of curriculum-aligned learning resources, classroom kits and school essentials.'];
    }

    private function orders(): array
    {
        return [
            ['number' => 'ORD-2026-2048', 'date' => '21 Oct 2026', 'vendor' => 'LearnWell Supplies', 'items' => 'Grade 10 Physics Kit · 10 items', 'amount' => '₹84,000', 'status' => 'Processing', 'tone' => 'information', 'progress' => 52],
            ['number' => 'ORD-2026-2032', 'date' => '19 Oct 2026', 'vendor' => 'Campus Cart', 'items' => 'A4 Ruled Notebook Pack · 6 items', 'amount' => '₹2,520', 'status' => 'Shipped', 'tone' => 'active', 'progress' => 78],
            ['number' => 'ORD-2026-2018', 'date' => '17 Oct 2026', 'vendor' => 'EduGear Partners', 'items' => 'Senior School Backpack · 24 items', 'amount' => '₹44,400', 'status' => 'Delivered', 'tone' => 'approved', 'progress' => 100],
        ];
    }

    private function cartItems(): array
    {
        return [
            ['product' => $this->products()[0], 'quantity' => 10, 'branch' => 'North campus', 'lineTotal' => '₹24,000'],
            ['product' => $this->products()[1], 'quantity' => 6, 'branch' => 'North campus', 'lineTotal' => '₹2,520'],
        ];
    }
}
