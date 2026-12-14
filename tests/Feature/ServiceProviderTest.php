<?php

it('boots the package', fn () => expect(config('invoices.currency.decimals'))->toBe(2));
