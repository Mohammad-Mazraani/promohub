<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

// US-23: View and print customer invoice
class InvoiceController extends Controller
{
    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load('order');

        abort_unless(
            $request->user()->isAdmin()
                || $invoice->order->client_id === $request->user()->id,
            403
        );

        $vendorBreakdown = $invoice->vendorBreakdown();

        return view('client.invoices.show', compact(
            'invoice',
            'vendorBreakdown'
        ));
    }
}
