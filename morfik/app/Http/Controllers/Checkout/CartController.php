<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Services\Cart\CartManager;
use App\Services\Cart\CartSummary;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(private CartManager $carts) {}

    public function show(Request $request)
    {
        return view('checkout.cart', ['summary' => CartSummary::for($this->carts->current(), $request->user()), 'checkoutOpen' => \App\Support\Legal::checkoutOpen()]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['type' => ['required', 'string'], 'id' => ['required', 'integer']]);

        try {
            $this->carts->add($data['type'], (int) $data['id']);
        } catch (InvalidArgumentException $e) {
            return back()->with('cart_error', $e->getMessage());
        }

        return redirect('/sepet')->with('status', __('Ürün sepete eklendi.'));
    }

    public function remove(int $item)
    {
        $this->carts->remove($item);

        return back()->with('status', __('Ürün sepetten çıkarıldı.'));
    }

    public function quantity(Request $request, int $item)
    {
        $qty = (int) $request->validate(['quantity' => ['required', 'integer', 'between:1,'.CartManager::MAX_QUANTITY]])['quantity'];

        try {
            $this->carts->setQuantity($item, $qty);
        } catch (InvalidArgumentException $e) {
            return back()->with('cart_error', $e->getMessage());
        }

        return back()->with('status', __('Adet güncellendi.'));
    }

    public function coupon(Request $request)
    {
        $cart = $this->carts->current(create: true);

        if ($request->has('remove')) {
            $cart->update(['coupon_code' => null]);

            return back()->with('status', __('Kupon kaldırıldı.'));
        }

        $code = strtoupper(trim((string) $request->validate(['code' => ['required', 'string', 'max:40']])['code']));
        $summary = CartSummary::for($cart->fill(['coupon_code' => $code]), $request->user());

        if ($summary->couponError || $summary->discount === 0) {
            return back()->with('cart_error', $summary->couponError ?? __('Kupon kodu geçersiz.'));
        }

        $cart->save();

        return back()->with('status', __('Kupon uygulandı.'));
    }
}
