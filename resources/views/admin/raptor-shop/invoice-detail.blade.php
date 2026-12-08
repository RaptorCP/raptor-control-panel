@extends('layouts.admin')

@section('title')
View Invoice
@endsection

@section('content-header')
<h1>View Invoice</h1>
<ol class="breadcrumb">
    <li><a href="/admin">Admin</a></li>
    <li>
        <a href="{{ route('admin.raptor.shop.invoices') }}">
            Shop Invoices
        </a>
    </li>
    <li class="active">View Invoice</li>
</ol>
@endsection

@section('content')

@php
    $snapshot = json_decode($invoice->invoice_snapshot, true) ?: [];
    $seller = $snapshot['seller'] ?? [];
    $number = \Pterodactyl\Services\Raptor\Shop\Settings::invoiceNumber($invoice);
@endphp

<style>
@media print {
    body * { visibility: hidden; }
    #raptor-print-invoice,
    #raptor-print-invoice * { visibility: visible; }
    #raptor-print-invoice {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white !important;
        color: black !important;
    }
    #raptor-print-invoice * {
        color: black !important;
    }
    .invoice-no-print { display: none !important; }
}
</style>

<div class="invoice-no-print" style="margin-bottom:20px;">
    <a class="btn btn-default"
       href="{{ route('admin.raptor.shop.invoices') }}">
        <i class="fa fa-arrow-left"></i> Back to Invoices
    </a>

    <button class="btn btn-primary pull-right"
            onclick="window.print()">
        <i class="fa fa-print"></i> Print / Save PDF
    </button>
</div>

<div class="box box-primary" id="raptor-print-invoice">
    <div class="box-body" style="padding:30px;">
        <h2>Invoice {{ $number }}</h2>

        <p>Issued: {{ $invoice->created_at }}</p>
        <p>Order: #{{ $invoice->order_id }}</p>

        <hr>

        <div class="row">
            <div class="col-md-6">
                <h4>Seller</h4>

                @foreach($seller as $key => $value)
                    @if(is_scalar($value) && $value !== '')
                    <p>
                        <strong>{{ ucfirst(str_replace('_',' ',$key)) }}:</strong>
                        {{ $value }}
                    </p>
                    @endif
                @endforeach
            </div>

            <div class="col-md-6">
                <h4>Customer</h4>
                <p>{{ $invoice->username ?? 'Deleted customer' }}</p>
                <p>{{ $invoice->email }}</p>
                <p>Customer ID: {{ $invoice->user_id }}</p>
            </div>
        </div>

        <hr>

        <table class="table table-bordered">
            <tr>
                <th>Description</th>
                <th>Amount</th>
            </tr>
            @foreach([
                'subtotal'=>'Subtotal',
                'discount'=>'Discount',
                'tax'=>'Tax'
            ] as $key=>$label)
                @if(isset($snapshot[$key]))
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ $invoice->currency }}
                        {{ number_format($snapshot[$key] / 100, 2) }}
                    </td>
                </tr>
                @endif
            @endforeach
            <tr>
                <th>Total Invoiced</th>
                <th>{{ $invoice->currency }}
                    {{ number_format($invoice->amount / 100, 2) }}
                </th>
            </tr>
        </table>

        <p>Payment provider: {{ ucfirst($invoice->provider) }}</p>
        <p>Paid period ends: {{ $invoice->period_end }}</p>
        <p>Payment reference: {{ $invoice->reference }}</p>
    </div>
</div>

@endsection
