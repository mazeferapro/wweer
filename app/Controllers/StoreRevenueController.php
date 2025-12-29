<?php

namespace App\Controllers;

use App\Controllers\Controller;
use App\Models\Setting;
use App\Models\StorePayment;
use Illuminate\Support\Collection;
use Psr\Http\Message\ResponseInterface;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class StoreRevenueController extends Controller
{
    public function index(ServerRequest $request, Response $response): ResponseInterface
    {
        $filterYear = (int) $request->getParam('year');

        $currency = Setting::getByCategory('store')->get('currency', 'USD');

        $yearsWithData = StorePayment::selectRaw('DISTINCT YEAR(timestamp) as year')
            ->where('currency', $currency)->pluck('year')
            ->map(static fn ($year) => (int) $year);

        $payments = StorePayment::disableCache()
            ->selectRaw('SUM(total) as total, MONTH(timestamp) as month, YEAR(timestamp) as year')
            ->where('currency', $currency)
            ->where(static fn ($query) => !$filterYear ?: $query->whereRaw('YEAR(timestamp) = ?', $filterYear))
            ->groupBy(['month', 'year'])
            ->get();

        $data = $this->nestByDate($payments);

        return $response->withJson([
            'data' => $data,
            'currency' => $currency,
            'years' => $yearsWithData,
        ]);
    }

    protected function nestByDate(Collection $flat): Collection
    {
        $data = new Collection();

        $blankYear = new Collection();
        for ($i = 1; $i <= 12; $i++)
            $blankYear[$i] = 0;

        $flat->pluck('year')
            ->each(static fn ($year) => $data[$year] = $blankYear);

        $flat->each(
            static fn ($entry) =>
            $data->get($entry->year)
                ->put($entry->month, (int) $entry->total)
        );

        return $data;
    }
}
