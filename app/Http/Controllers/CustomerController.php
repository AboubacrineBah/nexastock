<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::with('sales.payments')->orderBy('name')->get();

        return view('customers.index', compact('customers'));
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', ['customer' => $customer->load('sales.payments')]);
    }
}
