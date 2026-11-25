<?php

namespace App\Services\ServiceContract;

use App\Enums\EmployeePosition;
use App\Models\MsEmployee;
use App\Models\TransServiceContract;
use App\Models\TransServiceContractOperator;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Operator lapangan kontrak: tambah, akhiri tugas, dan ganti operator utama.
 * Operator diganti dengan mengakhiri tugas, bukan menghapus, agar LKH lama tetap utuh.
 */
class ManageContractOperatorsService
{
    /** @param  array{employee_id: int|string, start_date: string, is_primary?: bool|null, notes?: string|null}  $data */
    public function add(TransServiceContract $contract, array $data): TransServiceContractOperator
    {
        $data = Validator::make($data, [
            'employee_id' => ['required', 'integer'],
            'start_date' => ['required', 'date'],
            'is_primary' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($contract, $data): TransServiceContractOperator {
            $contract = TransServiceContract::query()->lockForUpdate()->findOrFail($contract->id);

            if (! MsEmployee::query()->whereKey($data['employee_id'])->activeWithPosition(EmployeePosition::Operator)->exists()) {
                throw ValidationException::withMessages(['employee_id' => 'Operator harus karyawan aktif berjabatan Operator.']);
            }

            $start = CarbonImmutable::parse($data['start_date']);
            if ($contract->operatorOn((int) $data['employee_id'], $start) !== null) {
                throw ValidationException::withMessages(['employee_id' => 'Karyawan ini sudah bertugas di kontrak pada tanggal tersebut.']);
            }

            $operator = $contract->operators()->create([
                'employee_id' => $data['employee_id'],
                'start_date' => $start->toDateString(),
                'is_primary' => false,
                'notes' => $data['notes'] ?? null,
            ]);

            if ((bool) ($data['is_primary'] ?? false)) {
                $this->makePrimary($operator);
            }

            return $operator->refresh();
        });
    }

    public function end(TransServiceContractOperator $operator, string $endDate): TransServiceContractOperator
    {
        return DB::transaction(function () use ($operator, $endDate): TransServiceContractOperator {
            $operator = TransServiceContractOperator::query()->lockForUpdate()->findOrFail($operator->id);
            $end = CarbonImmutable::parse($endDate);

            if ($end->lt($operator->start_date)) {
                throw ValidationException::withMessages(['end_date' => 'Akhir tugas tidak boleh sebelum mulai tugas.']);
            }

            if ($operator->is_primary) {
                throw new DomainException('Tetapkan operator utama lain sebelum mengakhiri tugas operator utama.');
            }

            $operator->update(['end_date' => $end->toDateString()]);

            return $operator;
        });
    }

    public function makePrimary(TransServiceContractOperator $operator): TransServiceContractOperator
    {
        return DB::transaction(function () use ($operator): TransServiceContractOperator {
            $operator = TransServiceContractOperator::query()->lockForUpdate()->findOrFail($operator->id);

            if ($operator->end_date !== null && $operator->end_date->lt(now()->startOfDay())) {
                throw new DomainException('Operator yang tugasnya sudah berakhir tidak dapat dijadikan operator utama.');
            }

            TransServiceContractOperator::query()->where('contract_id', $operator->contract_id)
                ->whereKeyNot($operator->id)->where('is_primary', true)->get()->each->update(['is_primary' => false]);
            $operator->update(['is_primary' => true]);

            return $operator;
        });
    }
}
