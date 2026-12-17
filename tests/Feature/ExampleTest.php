<?php

// Halaman utama berada di balik login: tamu dialihkan ke halaman masuk.
test('halaman utama mengarahkan tamu ke halaman login', function () {
    $this->get('/')->assertRedirectToRoute('login');
});
