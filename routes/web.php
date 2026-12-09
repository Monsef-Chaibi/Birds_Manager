<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BirdController;
use App\Http\Controllers\CageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EggController;
use App\Http\Controllers\FeedingController;
use App\Http\Controllers\IncubationSettingController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\QrCodeController;
use App\Livewire\Activities\Index as ActivitiesIndex;
use App\Livewire\Admin\ActivityLogs as AdminActivityLogs;
use App\Livewire\Admin\BirdDetails as AdminBirdDetails;
use App\Livewire\Admin\Birds as AdminBirds;
use App\Livewire\Admin\Breeding as AdminBreeding;
use App\Livewire\Admin\Cages as AdminCages;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\SystemInformation as AdminSystemInformation;
use App\Livewire\Admin\UserDetails as AdminUserDetails;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Auth\Access;
use App\Livewire\Auth\Verify;
use App\Livewire\Birds\Index as BirdsIndex;
use App\Livewire\Cages\Index as CagesIndex;
use App\Livewire\FeedingPrograms\Index as FeedingProgramsIndex;
use App\Livewire\Notes\Index as NotesIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $dashboard = auth()->user()?->is_admin ? 'admin.dashboard' : 'dashboard';

    return redirect()->route($dashboard);
})->name('home');
Route::get('/access', Access::class)->name('access');
Route::get('/verify', Verify::class)->name('verify');

Route::middleware('browser.auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', LogoutController::class)->name('logout');
    Route::get('/settings', SettingsIndex::class)->name('settings');

    Route::get('language/{locale}', function (string $locale) {
        abort_unless(in_array($locale, ['en', 'ar'], true), 404);
        session(['locale' => $locale]);

        return back();
    })->name('language.switch');
    Route::get('birds', BirdsIndex::class)->name('birds.index');
    Route::resource('birds', BirdController::class)->except('index');
    Route::post('birds/{bird}/assign', [BirdController::class, 'assign'])->name('birds.assign');
    Route::get('birds/{bird}/assignment', [BirdController::class, 'assignment'])->name('birds.assignment');
    Route::delete('birds/{bird}/unassign', [BirdController::class, 'unassign'])->name('birds.unassign');
    Route::get('cages', CagesIndex::class)->name('cages.index');
    Route::resource('cages', CageController::class)->except('index');
    Route::redirect('breeding-pairs', '/cages', 301);
    Route::resource('eggs', EggController::class);
    Route::get('eggs/{egg}/details', [EggController::class, 'details'])->name('eggs.details');
    Route::get('incubation-settings', [IncubationSettingController::class, 'index'])->name('incubation-settings.index');
    Route::post('incubation-settings', [IncubationSettingController::class, 'store'])->name('incubation-settings.store');
    Route::put('incubation-settings/{incubationSetting}', [IncubationSettingController::class, 'update'])->name('incubation-settings.update');
    Route::get('activities', ActivitiesIndex::class)->name('activities.index');
    Route::resource('activities', ActivityController::class)->except(['index', 'show']);
    Route::post('activities/{activity}/complete', [ActivityController::class, 'complete'])->name('activities.complete');
    Route::patch('activities/{activity}/reschedule', [ActivityController::class, 'reschedule'])->name('activities.reschedule');
    Route::get('calendar', [ActivityController::class, 'calendar'])->name('calendar');
    Route::get('calendar/events', [ActivityController::class, 'events'])->name('calendar.events');
    Route::get('activities/{activity}/details', [ActivityController::class, 'details'])->name('activities.details');
    Route::get('notes', NotesIndex::class)->name('notes.index');
    Route::resource('notes', NoteController::class)->except(['index', 'show']);
    Route::get('feeding-programs', FeedingProgramsIndex::class)->name('feeding-programs.index');
    Route::get('feeding/events', [FeedingController::class, 'events'])->name('feeding.events');
    Route::get('feeding/occurrences/{occurrence}/details', [FeedingController::class, 'details'])->name('feeding.details');
    Route::get('qr-codes', [QrCodeController::class, 'index'])->name('qr.index');
    Route::get('scan/bird/{token}', [QrCodeController::class, 'scanBird'])->name('qr.bird.scan');
    Route::get('scan/cage/{token}', [QrCodeController::class, 'scanCage'])->name('qr.cage.scan');
    Route::get('qr/bird/{token}/png', [QrCodeController::class, 'birdImage'])->name('qr.bird.image');
    Route::get('qr/cage/{token}/png', [QrCodeController::class, 'cageImage'])->name('qr.cage.image');
    Route::get('qr/bird/{token}/svg', [QrCodeController::class, 'birdSvg'])->name('qr.bird.svg');
    Route::get('qr/cage/{token}/svg', [QrCodeController::class, 'cageSvg'])->name('qr.cage.svg');
    Route::get('qr-labels.pdf', [QrCodeController::class, 'pdf'])->name('qr.pdf');
    Route::post('qr/{type}/{id}/regenerate', [QrCodeController::class, 'regenerate'])->name('qr.regenerate');
});

Route::middleware(['browser.auth', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', AdminDashboard::class)->name('dashboard');
        Route::get('/users', AdminUsers::class)->name('users.index');
        Route::get('/users/{user}', AdminUserDetails::class)->whereNumber('user')->name('users.show');
        Route::get('/birds', AdminBirds::class)->name('birds.index');
        Route::get('/birds/{bird}', AdminBirdDetails::class)->whereNumber('bird')->name('birds.show');
        Route::get('/cages', AdminCages::class)->name('cages.index');
        Route::get('/breeding', AdminBreeding::class)->name('breeding.index');
        Route::get('/activity', AdminActivityLogs::class)->name('activity.index');
        Route::get('/system', AdminSystemInformation::class)->name('system.index');
    });
