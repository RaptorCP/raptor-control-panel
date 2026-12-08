@extends('layouts.admin')

@section('title')
Shop Invoices
@endsection

@section('content-header')
<h1>Shop Invoices
    <small>Customer invoice management</small>
</h1>
<ol class="breadcrumb">
    <li><a href="/admin">Admin</a></li>
    <li class="active">Shop Invoices</li>
</ol>
@endsection

@section('content')

<div class="row">
    <div class="col-md-4">
        <div class="small-box bg-blue">
            <div class="inner">
                <h3>{{ number_format($total) }}</h3>
                <p>Total Invoices</p>
            </div>
            <div class="icon">
                <i class="fa fa-file-text-o"></i>
            </div>
        </div>
    </div>

    @foreach($totals as $currency => $amount)
    <div class="col-md-4">
        <div class="small-box bg-green">
            <div class="inner">
                <h3>{{ $currency }}
                    {{ number_format($amount / 100, 2) }}
                </h3>
                <p>Total Invoiced</p>
            </div>
            <div class="icon">
                <i class="fa fa-money"></i>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Search &amp; Filter Invoices</h3>
    </div>

    <div class="box-body">
        <form method="GET"
              action="{{ route('admin.raptor.shop.invoices') }}">

            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Search</label>
                    <input class="form-control" name="q"
                           value="{{ request('q') }}"
                           placeholder="Invoice, customer, email or order">
                </div>

                <div class="col-md-2 form-group">
                    <label>Payment Provider</label>
                    <select class="form-control" name="provider">
                        <option value="">All providers</option>
                        @foreach(['stripe','paypal','credit'] as $provider)
                        <option value="{{ $provider }}"
                            @selected(request('provider') === $provider)>
                            {{ ucfirst($provider) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 form-group">
                    <label>Currency</label>
                    <input class="form-control" name="currency"
                           maxlength="3" value="{{ request('currency') }}"
                           placeholder="GBP">
                </div>

                <div class="col-md-2 form-group">
                    <label>From</label>
                    <input class="form-control" type="date"
                           name="from" value="{{ request('from') }}">
                </div>

                <div class="col-md-2 form-group">
                    <label>To</label>
                    <input class="form-control" type="date"
                           name="to" value="{{ request('to') }}">
                </div>
            </div>

            <button class="btn btn-primary" type="submit">
                <i class="fa fa-search"></i> Search
            </button>

            <a class="btn btn-default"
               href="{{ route('admin.raptor.shop.invoices') }}">
                Reset
            </a>

            <button class="btn btn-success pull-right"
                    name="export" value="csv" type="submit">
                <i class="fa fa-download"></i> Export CSV
            </button>
        </form>
    </div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Customer Invoices</h3>
    </div>

    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Customer</th>
                    <th>Order</th>
                    <th>Invoice Date</th>
                    <th>Payment Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td>
                        <strong>{{ \Pterodactyl\Services\Raptor\Shop\Settings::invoiceNumber($invoice) }}</strong>
                    </td>
                    <td>
                        {{ $invoice->username ?? 'Deleted customer' }}
                        <div class="text-muted">{{ $invoice->email }}</div>
                    </td>
                    <td>#{{ $invoice->order_id }}</td>
                    <td>{{ $invoice->created_at }}</td>
                    <td>{{ ucfirst($invoice->provider) }}</td>
                    <td>
                        {{ $invoice->currency }}
                        {{ number_format($invoice->amount / 100, 2) }}
                    </td>
                    <td>
                        <span class="label label-success">Issued</span>
                    </td>
                    <td>
                        <a class="btn btn-primary btn-xs"
                           href="{{ route('admin.raptor.shop.invoice', $invoice->id) }}">
                            <i class="fa fa-eye"></i> View
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">
                        No invoices found.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="box-footer">
        {{ $invoices->links() }}
    </div>
</div>

@endsection
