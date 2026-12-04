<?php

use App\Livewire\Modules\Quotes\Form as QuoteForm;
use App\Livewire\Modules\Sales\Form as SaleForm;

test('quote quantity controls update totals and remove an empty line', function () {
    $form = new QuoteForm;
    $form->lines = [[
        'product_id' => 1,
        'name' => 'Producto cotizado',
        'quantity' => '2',
        'unit_price' => '10.00',
        'apply_iva' => false,
    ]];

    $form->updatedLines();
    expect($form->total)->toBe('20.00');

    $form->incrementLine(0);
    expect($form->lines[0]['quantity'])->toBe('3')
        ->and($form->total)->toBe('30.00');

    $form->decrementLine(0);
    $form->decrementLine(0);
    $form->decrementLine(0);

    expect($form->lines)->toBe([])
        ->and($form->total)->toBe('0.00');
});

test('sale quantity controls keep the total and payment amount synchronized', function () {
    $form = new SaleForm;
    $form->lines = [[
        'product_id' => 1,
        'name' => 'Producto vendido',
        'quantity' => '1',
        'unit_price' => '116.00',
        'apply_iva' => true,
    ]];

    $form->updatedLines();
    expect($form->total)->toBe('116.00')
        ->and($form->payments[0]['amount'])->toBe('116.00');

    $form->incrementLine(0);
    expect($form->lines[0]['quantity'])->toBe('2')
        ->and($form->subtotal)->toBe('200.00')
        ->and($form->taxTotal)->toBe('32.00')
        ->and($form->total)->toBe('232.00')
        ->and($form->payments[0]['amount'])->toBe('232.00');

    $form->decrementLine(0);
    expect($form->lines[0]['quantity'])->toBe('1')
        ->and($form->total)->toBe('116.00');
});

test('sale cash payment calculates change and shortfall', function () {
    $form = new SaleForm;
    $form->payments = [[
        'payment_method_id' => 1,
        'amount' => '200.00',
        'reference' => '',
        'cash_received' => '500.00',
    ]];

    expect($form->cashStateForPayment(0))->toBe([
        'change' => '300.00',
        'shortfall' => '0.00',
        'sufficient' => true,
    ]);

    $form->payments[0]['cash_received'] = '150.00';

    expect($form->cashStateForPayment(0))->toBe([
        'change' => '0.00',
        'shortfall' => '50.00',
        'sufficient' => false,
    ]);

    $form->payments[0]['cash_received'] = '200.00';

    expect($form->cashStateForPayment(0))->toBe([
        'change' => '0.00',
        'shortfall' => '0.00',
        'sufficient' => true,
    ]);
});

test('split sale payments calculate cash change against the cash line amount', function () {
    $form = new SaleForm;
    $form->payments = [
        [
            'payment_method_id' => 1,
            'amount' => '120.00',
            'reference' => '',
            'cash_received' => '200.00',
        ],
        [
            'payment_method_id' => 2,
            'amount' => '80.00',
            'reference' => '',
            'cash_received' => '',
        ],
    ];

    expect($form->cashStateForPayment(0))->toBe([
        'change' => '80.00',
        'shortfall' => '0.00',
        'sufficient' => true,
    ]);
});
