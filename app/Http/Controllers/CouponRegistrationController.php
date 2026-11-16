<?php

namespace App\Http\Controllers;

use App\Services\SmartViewCouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CouponRegistrationController extends Controller
{
    public function __construct(protected SmartViewCouponService $service)
    {
    }

    public function index()
    {
        page_title()->setTitle('Bulk Coupon Registration');

        return view('admin.coupon-registration.index', [
            'countries' => SmartViewCouponService::countryOptions(),
        ]);
    }

    /**
     * Read the uploaded Excel/CSV and return normalised rows (Name, Email, Phone).
     */
    public function parse(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country' => 'required|string',
            'file'    => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        if ($validator->fails() || !SmartViewCouponService::isValidCountry($request->input('country'))) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first() ?: 'Invalid country'], 422);
        }

        try {
            $sheet = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet();
            $data = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not read the file: ' . $e->getMessage()], 422);
        }

        $rows = [];
        foreach (array_slice($data, 1) as $row) { // first row is the header
            $phone = $this->service->normalizePhone($request->input('country'), (string) ($row[2] ?? ''));
            if ($phone === '') {
                continue;
            }
            $rows[] = [
                'name'  => trim((string) ($row[0] ?? '')),
                'email' => trim((string) ($row[1] ?? '')),
                'phone' => $phone,
            ];
        }

        if (!$rows) {
            return response()->json(['success' => false, 'message' => 'No data rows found in the file.'], 422);
        }

        return response()->json(['success' => true, 'rows' => $rows]);
    }

    /**
     * Register one batch of rows.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country'       => 'required|string',
            'coupon_id'     => 'required|string|max:100',
            'rows'          => 'required|array|min:1|max:20',
            'rows.*.phone'  => 'required|string',
            'rows.*.name'   => 'nullable|string|max:255',
            'rows.*.email'  => 'nullable|string|max:255',
        ]);

        if ($validator->fails() || !SmartViewCouponService::isValidCountry($request->input('country'))) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first() ?: 'Invalid country'], 422);
        }

        // A batch of calls to SmartView can outlast PHP's default 30s limit.
        @set_time_limit(120);

        $results = [];
        foreach ($request->input('rows') as $row) {
            $res = $this->service->register(
                $request->input('country'),
                trim($request->input('coupon_id')),
                $row['name'] ?? null,
                $row['email'] ?? null,
                $row['phone']
            );

            $results[] = [
                'phone'   => $row['phone'],
                'name'    => $row['name'] ?? '',
                'email'   => $row['email'] ?? '',
                'success' => $res['success'],
                'message' => $res['message'],
            ];
        }

        return response()->json(['success' => true, 'results' => $results]);
    }

    public function sample()
    {
        return response()->streamDownload(function () {
            echo "Name,Email,Phone\nJohn Doe,john@example.com,0501234567\n";
        }, 'coupon-registration-sample.csv', ['Content-Type' => 'text/csv']);
    }
}
