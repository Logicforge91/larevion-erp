<?php

use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/pricing', [HomeController::class, 'pricing'])->name('website.pricing');
Route::view('/privacy', 'website-page', [
    'label' => 'Privacy policy',
    'title' => 'Privacy & school data',
    'summary' => 'Contact your school for the privacy notice that applies to your workspace.',
    'cards' => [
        ['Scope and purpose', 'Ask your school which notice covers its use of student and staff records.', null],
        ['Rights and responsibilities', 'Direct questions about your own school records to your school administrator.', null],
        ['Contact and support', 'Get help finding the right workspace or contact channel.', 'website.help-center'],
    ],
])->name('website.privacy');
Route::view('/terms', 'website-page', [
    'label' => 'Terms of service',
    'title' => 'Platform terms',
    'summary' => 'Contact your school or platform representative for the agreement that applies to your workspace.',
    'cards' => [
        ['Scope and purpose', 'Ask your administrator for the agreement covering your school’s subscription.', null],
        ['Rights and responsibilities', 'Your school can answer questions about authorized use of its workspace.', null],
        ['Contact and support', 'Contact the SchoolOS team with a question about a school subscription.', 'website.contact'],
    ],
])->name('website.terms');
Route::view('/accessibility', 'website-page', [
    'label' => 'Accessibility statement',
    'title' => 'Accessibility at SchoolOS',
    'summary' => 'We aim to make every SchoolOS workspace usable by everyone, including people who rely on assistive technology.',
    'cards' => [
        ['Keyboard navigation', 'All workspaces support full keyboard operation, visible focus, and skip-to-content links.', null],
        ['Screen reader support', 'Pages use semantic landmarks, labels, and live regions for status messages.', null],
        ['Report an issue', 'Tell us about an accessibility barrier and we will work to fix it.', 'website.contact'],
    ],
])->name('website.accessibility');
Route::get('/status', [HomeController::class, 'status'])->name('website.status');
Route::get('/certificates/verify/{code}', [CertificateVerificationController::class, 'show'])->name('certificate.verify');
Route::view('/contact', 'website-enquiry', ['demo' => false])->name('website.contact');
Route::view('/book-demo', 'website-enquiry', ['demo' => true])->name('website.demo');
Route::post('/contact', [HomeController::class, 'submitEnquiry'])->middleware('throttle:5,1')->name('website.contact.store');
Route::post('/book-demo', [HomeController::class, 'submitEnquiry'])->middleware('throttle:5,1')->name('website.demo.store');
Route::view('/features', 'website-page', [
    'label' => 'Features',
    'title' => 'Everything your school needs',
    'summary' => 'A connected suite for academics and school operations.',
    'cards' => [
        ['Admissions & academics', 'Manage applications, class timetables and student records.', 'login?module=school_admin'],
        ['Finance & operations', 'Track school fees and review payments.', 'login?module=accountant'],
        ['Connected school community', 'Follow homework and school updates.', 'login?module=parent'],
    ],
])->name('website.features');

Route::view('/solutions', 'website-page', [
    'label' => 'Solutions',
    'title' => 'Built for every school',
    'summary' => 'Single campuses and multi-campus organizations.',
    'cards' => [
        ['School administration', 'Manage staff, students and campus operations.', 'login?module=school_admin'],
        ['Platform administration', 'Manage schools and subscriptions across the network.', 'platform.owner.home'],
        ['Teaching & learning', 'Access your classes and assignments.', 'login?module=teacher'],
    ],
])->name('website.solutions');

Route::view('/about', 'website-page', [
    'label' => 'About',
    'title' => 'Make school management simpler',
    'summary' => 'A unified experience for your school community.',
    'cards' => [
        ['School leaders', 'Review school activity in the principal workspace.', 'login?module=principal'],
        ['School teams', 'Coordinate staffing and school operations.', 'login?module=hr'],
        ['Families', 'Access your family’s school information.', 'login?module=parent'],
    ],
])->name('website.about');

Route::view('/help-center', 'website-page', [
    'label' => 'Help center',
    'title' => 'How can we help?',
    'summary' => 'Find your workspace or recover access to your account.',
    'cards' => [
        ['Account access', 'Reset your password using your account email.', 'password.request'],
        ['Student sign-in', 'Open your student workspace.', 'login?module=student'],
        ['Parent sign-in', 'Open your parent workspace.', 'login?module=parent'],
    ],
])->name('website.help-center');
Route::get('/platform-owner', [HomeController::class, 'platformOwner'])->name('platform.owner.home');

Route::redirect('/schools', '/super-admin/schools')
    ->middleware(['auth', 'platform.access'])
    ->name('schools.index');
