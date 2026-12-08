<?php

namespace Pterodactyl\Http\Controllers\Raptor\Shop;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\Shop\Settings;

class InvoiceAdminController extends Controller
{
    private function query()
    {
        return DB::table('raptor_shop_cycles as c')
            ->join('raptor_shop_orders as o', 'o.id', '=', 'c.order_id')
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->select(
                'c.*',
                'o.public_id',
                'o.user_id',
                'u.username',
                'u.email'
            );
    }

    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:191',
            'provider' => 'nullable|in:stripe,paypal,credit',
            'currency' => 'nullable|string|size:3',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);

        $query = $this->query();

        if ($request->filled('provider')) {
            $query->where('c.provider', $request->provider);
        }

        if ($request->filled('currency')) {
            $query->where('c.currency', strtoupper($request->currency));
        }

        if ($request->filled('from')) {
            $query->whereDate('c.created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('c.created_at', '<=', $request->to);
        }

        $search = trim((string)$request->input('q', ''));

        $rows = $query->orderByDesc('c.id')->lazy(500);

        if ($search !== '') {
            $rows = $rows->filter(function ($invoice) use ($search) {
                foreach ([
                    Settings::invoiceNumber($invoice),
                    $invoice->username,
                    $invoice->email,
                    $invoice->order_id,
                    $invoice->public_id,
                ] as $value) {
                    if (stripos((string)$value, $search) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');

                fputcsv($out, [
                    'Invoice', 'Customer', 'Email', 'Order',
                    'Date', 'Provider', 'Currency', 'Amount'
                ]);

                $safe = static function ($value) {
                    $value = (string)$value;

                    return preg_match('/^[\s]*[=+\-@]/u', $value)
                        ? "'".$value : $value;
                };

                foreach ($rows as $invoice) {
                    fputcsv($out, array_map($safe, [
                        Settings::invoiceNumber($invoice),
                        $invoice->username,
                        $invoice->email,
                        $invoice->order_id,
                        $invoice->created_at,
                        $invoice->provider,
                        $invoice->currency,
                        number_format($invoice->amount / 100, 2, '.', ''),
                    ]));
                }

                fclose($out);
            }, 'raptor-invoices-'.now()->format('Y-m-d').'.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        $page = max(1, (int)$request->input('page', 1));
        $perPage = 25;
        $total = 0;
        $totals = [];
        $items = [];

        foreach ($rows as $invoice) {
            $currency = $invoice->currency;

            $totals[$currency] = ($totals[$currency] ?? 0)
                + (int)$invoice->amount;

            if ($total >= ($page - 1) * $perPage
                && count($items) < $perPage) {
                $items[] = $invoice;
            }

            $total++;
        }

        $invoices = new LengthAwarePaginator(
            $items, $total, $perPage, $page,
            [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]
        );

        return view('admin.raptor-shop.invoices', compact(
            'invoices', 'total', 'totals'
        ));
    }

    public function show(int $id)
    {
        $invoice = $this->query()->where('c.id', $id)->first();

        abort_unless($invoice, 404);

        return view(
            'admin.raptor-shop.invoice-detail',
            compact('invoice')
        );
    }
}
