<?php

it('mengarahkan tamu ke halaman login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('menampilkan halaman login', function () {
    $this->get(route('login'))->assertOk()->assertSee('Masuk ke akun Anda');
});

it('bisa masuk dan keluar', function () {
    $this->post(route('login'), ['email' => 'admin@mohalka.test', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('menolak kata sandi yang salah', function () {
    $this->from(route('login'))
        ->post(route('login'), ['email' => 'admin@mohalka.test', 'password' => 'salah-sekali'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('menolak akun yang dinonaktifkan', function () {
    $this->post(route('login'), ['email' => 'lina.marlina@mohalka.test', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('menyimpan kata sandi dalam bentuk hash', function () {
    expect(userByEmail('admin@mohalka.test')->getAuthPassword())->not->toBe('password');
});
