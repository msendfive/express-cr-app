<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('mengganti password dengan password lama yang benar', function () {
    $u = Make::eks();

    $this->actingAs($u)->put('/profile/password', [
        'current_password' => 'password123', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
    ])->assertRedirect(route('profile.password.edit'))->assertSessionHasNoErrors();

    expect(Hash::check('baru-12345', $u->fresh()->password))->toBeTrue();
});

it('menolak password lama yang salah', function () {
    $u = Make::eks();

    $this->actingAs($u)->put('/profile/password', [
        'current_password' => 'salah', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
    ])->assertSessionHasErrors('current_password');

    expect(Hash::check('password123', $u->fresh()->password))->toBeTrue();
});

it('menolak konfirmasi tidak cocok, password pendek, dan password yang sama', function () {
    $this->actingAs(Make::eks());

    $this->put('/profile/password', ['current_password' => 'password123', 'password' => 'baru-12345', 'password_confirmation' => 'beda'])
        ->assertSessionHasErrors('password');
    $this->put('/profile/password', ['current_password' => 'password123', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
        ->assertSessionHasErrors('password');
    $this->put('/profile/password', ['current_password' => 'password123', 'password' => 'password123', 'password_confirmation' => 'password123'])
        ->assertSessionHasErrors('password');
});
