<?php

it('mengarahkan halaman utama ke dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});
