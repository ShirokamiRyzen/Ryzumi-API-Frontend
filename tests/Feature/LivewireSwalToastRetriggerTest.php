<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function extractFlashWireKey(string $html, string $prefix): ?string
{
    if (preg_match('/wire:key="(' . preg_quote($prefix, '/') . '[^"]+)"/', $html, $matches)) {
        return $matches[1];
    }

    return null;
}

it('renders a fresh unique wire:key on consecutive toast actions', function () {
    $admin = User::factory()->create([
        'role' => 1,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin);

    $component = Livewire::test('dashboards.configs.index')
        ->set('name', 'Node One')
        ->set('region', 'SG-01')
        ->set('api_url', 'https://node1.example.com')
        ->call('save');

    $firstHtml = $component->html();
    $firstKey = extractFlashWireKey($firstHtml, 'flash-config-success-');

    expect($firstHtml)->toContain('window.showToast(');
    expect($firstKey)->not->toBeNull();

    $component
        ->set('name', 'Node Two')
        ->set('region', 'ID-01')
        ->set('api_url', 'https://node2.example.com')
        ->call('save');

    $secondHtml = $component->html();
    $secondKey = extractFlashWireKey($secondHtml, 'flash-config-success-');

    expect($secondHtml)->toContain('window.showToast(');
    expect($secondKey)->not->toBeNull();
    expect($secondKey)->not->toBe($firstKey);
});

it('renders a fresh unique wire:key on consecutive swal actions', function () {
    $user = User::factory()->create([
        'role' => 2,
        'password' => Hash::make('old-password-123'),
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user);

    $component = Livewire::test('dashboards.profile')
        ->set('current_password', 'old-password-123')
        ->set('new_password', 'new-password-123')
        ->set('new_password_confirmation', 'new-password-123')
        ->call('updatePassword');

    $firstHtml = $component->html();
    $firstKey = extractFlashWireKey($firstHtml, 'flash-password-success-');

    expect($firstHtml)->toContain('window.showSwal(');
    expect($firstKey)->not->toBeNull();

    $component
        ->set('current_password', 'new-password-123')
        ->set('new_password', 'newer-password-123')
        ->set('new_password_confirmation', 'newer-password-123')
        ->call('updatePassword');

    $secondHtml = $component->html();
    $secondKey = extractFlashWireKey($secondHtml, 'flash-password-success-');

    expect($secondHtml)->toContain('window.showSwal(');
    expect($secondKey)->not->toBeNull();
    expect($secondKey)->not->toBe($firstKey);
});
