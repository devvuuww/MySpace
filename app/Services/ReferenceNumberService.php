<?php

namespace App\Services;

use App\Models\Request as RequestModel;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    /**
     * R1. Reference number: MS-YYMM-NNNN (Asia/Jakarta month), one sequence per month
     * shared by room bookings and banner requests. Generate inside a transaction with lockForUpdate.
     */
    public function generate(string $table = 'requests', ?string $prefixCode = null): string
    {
        $prefix = 'MS-' . Carbon::now('Asia/Jakarta')->format('ym') . '-';

        $runner = function () use ($prefix): string {
            $rows = DB::table('requests')
                ->where('reference_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('reference_no');

            $maxSeq = 0;
            foreach ($rows as $ref) {
                if (preg_match('/-(\d{4})$/', (string) $ref, $m)) {
                    $num = (int) $m[1];
                    if ($num < 9999 && $num > $maxSeq) {
                        $maxSeq = $num;
                    }
                }
            }

            $nextSeq = $maxSeq + 1;
            if ($nextSeq > 9999) {
                $nextSeq = 1;
            }

            $existingSet = array_flip($rows->all());
            $attempts = 0;
            while ($attempts < 10000) {
                $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
                if (! isset($existingSet[$candidate])) {
                    return $candidate;
                }
                $nextSeq++;
                if ($nextSeq > 9999) {
                    $nextSeq = 1;
                }
                $attempts++;
            }

            throw new \RuntimeException('Unable to generate a free reference number.');
        };

        if (DB::transactionLevel() > 0) {
            return $runner();
        }

        return DB::transaction($runner);
    }

    /**
     * Create a Request row with a generated reference_no; on duplicate key (SQLSTATE 23000), regenerate and retry once.
     */
    public function createRequestWithRetry(array $payload): RequestModel
    {
        $runner = function () use ($payload): RequestModel {
            $refNo = $this->generate('requests');
            try {
                return RequestModel::create(array_merge($payload, [
                    'reference_no' => $refNo,
                ]));
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
                if ($sqlState !== '23000') {
                    throw $e;
                }
                $retryRefNo = $this->generate('requests');
                return RequestModel::create(array_merge($payload, [
                    'reference_no' => $retryRefNo,
                ]));
            }
        };

        if (DB::transactionLevel() > 0) {
            return $runner();
        }

        return DB::transaction($runner);
    }
}
