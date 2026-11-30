<?php

namespace Tests\Feature;

use Illuminate\Support\MessageBag;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SellerProductValidationFeedbackTest extends TestCase
{
    public function test_product_form_displays_validation_errors(): void
    {
        Schema::shouldReceive('hasTable')->andReturn(false);

        $errors = new ViewErrorBag();
        $errors->put('default', new MessageBag([
            'category_id' => ['The selected category is invalid.'],
        ]));

        $html = view('seller.product_add', [
            'categories' => collect(),
            'isArindo' => false,
            'errors' => $errors,
        ])->render();

        $this->assertStringContainsString('Product not added. Please correct the following:', $html);
        $this->assertStringContainsString('The selected category is invalid.', $html);
    }
}
