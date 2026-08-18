<?php

use App\Services\ConcurrencyService;

test('ConcurrencyService runs multiple callables and returns results', function () {
    $results = ConcurrencyService::run(
        fn () => 1 + 1,
        fn () => 2 * 3,
        fn () => 'hello ' . 'world'
    );

    expect($results)->toBe([2, 6, 'hello world']);
});

test('ConcurrencyService maps over collections or arrays', function () {
    $items = [1, 2, 3, 4];
    $results = ConcurrencyService::map($items, function ($item) {
        return $item * 10;
    });

    expect($results)->toBe([10, 20, 30, 40]);
});
