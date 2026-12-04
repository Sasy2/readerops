<?php

namespace App\Sync;

use App\Customers\CustomerRegistrar;
use App\Enums\SyncRecordType;
use App\Enums\SyncStatus;
use App\Exceptions\ApiErrorRenderer;
use App\Http\Requests\Distributor\RegisterCustomerRequest;
use App\Http\Requests\Distributor\StoreSaleRequest;
use App\Http\Requests\Distributor\StoreScreeningRequest;
use App\Http\Requests\Distributor\StoreWalkAwayRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\SaleResource;
use App\Http\Resources\ScreeningResource;
use App\Http\Resources\WalkAwayResource;
use App\Models\Profile;
use App\Sales\SaleRecorder;
use App\Sales\WalkAwayRecorder;
use App\Screening\ScreeningRecorder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * D-37, D-39, X-03, X-06: stores the records the phone queued offline, in the order it sends
 * them, and says what happened to each. Every record goes through the same checks and the same
 * code as its own endpoint, so a sync can't store anything those would refuse. One record's
 * rejection never stops the others, and each record is stored on its own, so a retried sync
 * only stores what is still missing.
 */
class SyncProcessor
{
    public function __construct(
        private CustomerRegistrar $customers,
        private ScreeningRecorder $screenings,
        private SaleRecorder $sales,
        private WalkAwayRecorder $walkAways,
    ) {}

    /**
     * @param  list<array{type: string, key: string, data: array<string, mixed>}>  $records  the validated SyncRequest records
     * @param  Request  $request  the sync request, for the signed-in distributor
     * @return list<SyncResult> one per record, in the order sent
     */
    public function process(array $records, Request $request): array
    {
        /** @var Profile $distributor */
        $distributor = $request->user();

        // Customer keys → server ids, so a screening can name a customer registered offline.
        $customerIds = [];
        $results = [];
        foreach ($records as $record) {
            $type = SyncRecordType::from($record['type']);
            try {
                $result = match ($type) {
                    SyncRecordType::Customer => $this->customer($record, $request, $distributor),
                    SyncRecordType::Screening => $this->screening($record, $request, $distributor, $customerIds),
                    SyncRecordType::Sale => $this->sale($record, $request, $distributor),
                    SyncRecordType::WalkAway => $this->walkAway($record, $request, $distributor),
                };
            } catch (ValidationException $exception) {
                $result = $this->rejected($record['key'], $type, 422, $exception->errors());
            } catch (HttpExceptionInterface $exception) {
                $result = $this->rejected($record['key'], $type, $exception->getStatusCode());
            }

            if ($type === SyncRecordType::Customer && $result->record !== null) {
                $customerIds[$record['key']] = $result->record['id'];
            }
            $results[] = $result;
        }

        return $results;
    }

    /**
     * D-08, D-09, D-40: a customer registered offline. A phone already registered, by anyone,
     * is a duplicate: the phone couldn't look them up offline, and their screenings attach
     * to the customer already registered.
     *
     * @param  array{type: string, key: string, data: array<string, mixed>}  $record
     */
    private function customer(array $record, Request $request, Profile $distributor): SyncResult
    {
        /** @var array{phone: string, name: string, date_of_birth: string, sex: string, language: string, consent: bool} $validated */
        $validated = $this->validate(RegisterCustomerRequest::class, $record['data'], $request);
        ['customer' => $customer, 'created' => $created] = $this->customers->register($validated, $distributor->id);

        return $this->stored($record['key'], SyncRecordType::Customer, $created, new CustomerResource($customer), $request);
    }

    /**
     * S-93: a screening, as POST /api/distributor/screenings takes it. `customer_key` instead
     * of `customer_id` names a customer record earlier in this sync.
     *
     * @param  array{type: string, key: string, data: array<string, mixed>}  $record
     * @param  array<string, int>  $customerIds
     *
     * @throws ValidationException when `customer_key` names no customer stored in this sync
     */
    private function screening(array $record, Request $request, Profile $distributor, array $customerIds): SyncResult
    {
        $data = $record['data'];
        if (array_key_exists('customer_key', $data)) {
            $customerKey = $data['customer_key'];
            unset($data['customer_key']);
            if (! is_string($customerKey) || ! array_key_exists($customerKey, $customerIds)) {
                throw ValidationException::withMessages(['customer_key' => 'This customer was not saved in this sync. Send the customer again.']);
            }
            $data['customer_id'] = $customerIds[$customerKey];
        }

        $validated = $this->validate(StoreScreeningRequest::class, $data, $request);
        // A-04: only a trained distributor may screen.
        if (! $distributor->distributor?->canScreen()) {
            throw new AccessDeniedHttpException;
        }
        ['screening' => $screening, 'created' => $created] = $this->screenings->record($validated, $distributor->id);

        return $this->stored($record['key'], SyncRecordType::Screening, $created, new ScreeningResource($screening->loadCount('symbols')), $request);
    }

    /**
     * D-26 to D-30: a sale, as POST /api/distributor/sales takes it. Its screening must already
     * be stored, earlier in this sync or before.
     *
     * @param  array{type: string, key: string, data: array<string, mixed>}  $record
     */
    private function sale(array $record, Request $request, Profile $distributor): SyncResult
    {
        /** @var array{idempotency_key: string, screening_id: string, sold_power: float|int|string, payment_method: string, sold_at: string} $validated */
        $validated = $this->validate(StoreSaleRequest::class, $record['data'], $request);
        ['sale' => $sale, 'created' => $created] = $this->sales->record($validated, $distributor->id);

        return $this->stored($record['key'], SyncRecordType::Sale, $created, new SaleResource($sale), $request);
    }

    /**
     * D-31, S-88: a walk-away, as POST /api/distributor/walk-aways takes it. Its screening must
     * already be stored, earlier in this sync or before.
     *
     * @param  array{type: string, key: string, data: array<string, mixed>}  $record
     */
    private function walkAway(array $record, Request $request, Profile $distributor): SyncResult
    {
        /** @var array{idempotency_key: string, screening_id: string, lens_power: float|int|string, recorded_at: string} $validated */
        $validated = $this->validate(StoreWalkAwayRequest::class, $record['data'], $request);
        ['walkAway' => $walkAway, 'created' => $created] = $this->walkAways->record($validated, $distributor->id);

        return $this->stored($record['key'], SyncRecordType::WalkAway, $created, new WalkAwayResource($walkAway), $request);
    }

    /**
     * Runs a Form Request's rules, messages and after-checks on one record's data, for the
     * signed-in user, exactly as its own endpoint would.
     *
     * @param  class-string<FormRequest>  $formRequest
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validate(string $formRequest, array $data, Request $request): array
    {
        $base = Request::create($request->getUri(), 'POST', $data);
        $base->setUserResolver($request->getUserResolver());

        $form = $formRequest::createFrom($base);
        $form->setContainer(app())->setRedirector(app(Redirector::class));
        $form->validateResolved();

        return $form->validated();
    }

    private function stored(string $key, SyncRecordType $type, bool $created, JsonResource $record, Request $request): SyncResult
    {
        // Resolved now, so the record reads the same as its own endpoint's `data`.
        return new SyncResult($key, $type, $created ? SyncStatus::Accepted : SyncStatus::Duplicate, $record->resolve($request));
    }

    /**
     * @param  array<string, list<string>>|null  $details  field errors, for a 422
     */
    private function rejected(string $key, SyncRecordType $type, int $status, ?array $details = null): SyncResult
    {
        return new SyncResult($key, $type, SyncStatus::Rejected, error: [
            'code' => ApiErrorRenderer::codeFor($status),
            'message' => ApiErrorRenderer::messageFor($status),
            'details' => $details,
        ]);
    }
}
