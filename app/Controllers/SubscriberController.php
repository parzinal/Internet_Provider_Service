<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\PlanService;
use App\Services\SubscriberService;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class SubscriberController extends Controller
{
    private const ALLOWED_STATUSES = ['active', 'for_reactivation', 'terminated'];
    private const ALLOWED_ID_TYPES = [
        'national_id',
        'driver_license',
        'passport',
        'umid',
        'voter_id',
        'postal_id',
        'other',
    ];
    private const ALLOWED_ID_PHOTO_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_ID_PHOTO_BYTES = 5242880;

    private SubscriberService $subscribers;
    private PlanService $plans;

    public function __construct()
    {
        $this->subscribers = new SubscriberService();
        $this->plans = new PlanService();
    }

    public function index(Request $request)
    {
        $filters = [
            'name' => trim((string) $request->query('name', '')),
            'status' => trim((string) $request->query('status', '')),
            'address' => trim((string) $request->query('address', '')),
        ];

        return $this->view('subscribers.index', [
            'filters' => $filters,
            'rows' => $this->subscribers->search($filters),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function create(Request $request)
    {
        return $this->view('subscribers.create', [
            'plans' => $this->plans->listActive(),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function masterlist(Request $request)
    {
        $filters = $this->resolveMasterlistFilters($request);

        return $this->view('subscribers.masterlist', [
            'filters' => $filters,
            'status_options' => self::ALLOWED_STATUSES,
            'rows' => $this->subscribers->search($filters),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function exportMasterlist(Request $request): Response
    {
        $filters = $this->resolveMasterlistFilters($request);
        $rows = $this->subscribers->search($filters);

        $headers = [
            'ID',
            'Account #',
            'Subscriber',
            'Status',
            'Type',
            'Plan',
            'Address',
            'Monthly Fee',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Masterlist');
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->setAutoFilter('A1:H1');

        $rowNumber = 2;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $subscriberName = trim(
                (string) ($row['last_name'] ?? '') . ', ' .
                (string) ($row['first_name'] ?? '') . ' ' .
                (string) ($row['middle_name'] ?? '')
            );
            $subscriberName = trim(preg_replace('/\s+/', ' ', $subscriberName) ?? $subscriberName);

            $status = strtolower(trim((string) ($row['status'] ?? '')));
            $statusLabel = str_replace('_', ' ', ucwords($status, '_'));

            $subscriberType = strtolower(trim((string) ($row['subscriber_type'] ?? 'new_subscriber')));
            $subscriberTypeLabel = $subscriberType === 'regular' ? 'Regular' : 'New Subscriber';

            $accountNumber = trim((string) ($row['account_number'] ?? ''));
            if ($accountNumber === '') {
                $accountNumber = '-';
            }

            if ($subscriberName === '') {
                $subscriberName = '-';
            }

            $planName = trim((string) ($row['plan_name'] ?? ''));
            if ($planName === '') {
                $planName = '-';
            }

            $address = trim((string) ($row['address'] ?? ''));
            if ($address === '') {
                $address = '-';
            }

            $monthlyFee = (float) ($row['cable_fee'] ?? 0) + (float) ($row['internet_fee'] ?? 0);

            $sheet->setCellValueExplicit(
                'A' . $rowNumber,
                (string) ((int) ($row['id'] ?? 0)),
                DataType::TYPE_STRING
            );
            $sheet->setCellValueExplicit('B' . $rowNumber, $this->sanitizeExportCell($accountNumber), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $rowNumber, $this->sanitizeExportCell($subscriberName), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $rowNumber, $this->sanitizeExportCell($statusLabel), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $rowNumber, $this->sanitizeExportCell($subscriberTypeLabel), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('F' . $rowNumber, $this->sanitizeExportCell($planName), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G' . $rowNumber, $this->sanitizeExportCell($address), DataType::TYPE_STRING);
            $sheet->setCellValue('H' . $rowNumber, $monthlyFee);

            $rowNumber++;
        }

        if ($rowNumber > 2) {
            $sheet->getStyle('H2:H' . ($rowNumber - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = ob_get_clean();
        $content = is_string($content) ? $content : '';
        $spreadsheet->disconnectWorksheets();

        $downloadName = 'subscriber_masterlist_' . date('Ymd_His') . '.xlsx';

        return Response::html($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function details(Request $request)
    {
        $subscriberId = (int) $request->query('subscriber_id', 0);

        if ($subscriberId <= 0) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid subscriber request.',
            ], 400);
        }

        try {
            $details = $this->subscribers->detailsWithPayments($subscriberId);

            if (!is_array($details)) {
                return Response::json([
                    'success' => false,
                    'message' => 'Subscriber not found.',
                ], 404);
            }

            return Response::json([
                'success' => true,
                'data' => $details,
            ]);
        } catch (\Throwable) {
            return Response::json([
                'success' => false,
                'message' => 'Unable to load subscriber details.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $input = [
            'account_number' => trim((string) $request->input('account_number', '')),
            'first_name' => trim((string) $request->input('first_name', '')),
            'last_name' => trim((string) $request->input('last_name', '')),
            'middle_name' => trim((string) $request->input('middle_name', '')),
            'status' => strtolower(trim((string) $request->input('status', 'active'))),
            'activated_at' => trim((string) $request->input('activated_at', '')),
            'plan_name' => trim((string) $request->input('plan_name', '')),
            'id_type' => strtolower(trim((string) $request->input('id_type', 'other'))),
            'contact_number' => trim((string) $request->input('contact_number', '')),
            'email' => trim((string) $request->input('email', '')),
            'address' => trim((string) $request->input('address', '')),
            'total_cable_meters' => (string) $request->input('total_cable_meters', '0'),
            'free_cable_meters' => (string) $request->input('free_cable_meters', ''),
            'extra_meter_rate' => (string) $request->input('extra_meter_rate', ''),
            'modem_cost' => (string) $request->input('modem_cost', '0'),
            'misc_fee' => (string) $request->input('misc_fee', '0'),
            'due_day_override' => (string) $request->input('due_day_override', ''),
            'cable_fee' => (string) $request->input('cable_fee', (string) config('billing.default_cable_fee', 150)),
            'internet_fee' => (string) $request->input('internet_fee', (string) config('billing.default_internet_fee', 250)),
        ];

        $validation = Validator::validate($input, [
            'account_number' => 'required|max:30',
            'first_name' => 'required|max:60',
            'last_name' => 'required|max:60',
            'activated_at' => 'required|max:10',
            'plan_name' => 'required|max:80',
            'id_type' => 'required|max:40',
            'email' => 'email|max:120',
            'total_cable_meters' => 'required|numeric',
            'modem_cost' => 'required|numeric',
            'misc_fee' => 'required|numeric',
            'cable_fee' => 'required|numeric',
            'internet_fee' => 'required|numeric',
        ]);

        if (!$validation['valid']) {
            Session::flash('error', 'Subscriber validation failed.');
            return $this->redirect('/subscribers/create');
        }

        if (!in_array($input['status'], self::ALLOWED_STATUSES, true)) {
            Session::flash('error', 'Invalid subscriber status.');
            return $this->redirect('/subscribers/create');
        }

        if (!in_array($input['id_type'], self::ALLOWED_ID_TYPES, true)) {
            Session::flash('error', 'Invalid ID type selected.');
            return $this->redirect('/subscribers/create');
        }

        $activationDate = $this->normalizeActivationDate((string) $input['activated_at']);
        if ($activationDate === null) {
            Session::flash('error', 'Activation date must be valid, not in the future, and use day 1-30 only.');
            return $this->redirect('/subscribers/create');
        }
        $input['activated_at'] = $activationDate;

        if (!$this->isValidDueDayOverride((string) $input['due_day_override'])) {
            Session::flash('error', 'Due day override must be between 1 and 30.');
            return $this->redirect('/subscribers/create');
        }

        try {
            $input['id_photo_path'] = $this->processIdPhotoUpload($request->file('id_photo'), true);
            $subscriberId = $this->subscribers->create($input, $this->actorUserId());
            Session::flash('success', 'Subscriber created. ID: ' . $subscriberId);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Subscriber creation failed: ' . $exception->getMessage());
        }

        return $this->redirect('/subscribers');
    }

    public function update(Request $request)
    {
        $input = [
            'subscriber_id' => (string) $request->input('subscriber_id', ''),
            'account_number' => trim((string) $request->input('account_number', '')),
            'first_name' => trim((string) $request->input('first_name', '')),
            'last_name' => trim((string) $request->input('last_name', '')),
            'middle_name' => trim((string) $request->input('middle_name', '')),
            'status' => strtolower(trim((string) $request->input('status', 'active'))),
            'plan_name' => trim((string) $request->input('plan_name', '')),
            'id_type' => strtolower(trim((string) $request->input('id_type', 'other'))),
            'contact_number' => trim((string) $request->input('contact_number', '')),
            'email' => trim((string) $request->input('email', '')),
            'address' => trim((string) $request->input('address', '')),
            'total_cable_meters' => (string) $request->input('total_cable_meters', '0'),
            'free_cable_meters' => (string) $request->input('free_cable_meters', ''),
            'extra_meter_rate' => (string) $request->input('extra_meter_rate', ''),
            'modem_cost' => (string) $request->input('modem_cost', '0'),
            'misc_fee' => (string) $request->input('misc_fee', '0'),
            'due_day_override' => (string) $request->input('due_day_override', ''),
            'cable_fee' => (string) $request->input('cable_fee', (string) config('billing.default_cable_fee', 150)),
            'internet_fee' => (string) $request->input('internet_fee', (string) config('billing.default_internet_fee', 250)),
        ];

        $validation = Validator::validate($input, [
            'subscriber_id' => 'required|numeric',
            'account_number' => 'required|max:30',
            'first_name' => 'required|max:60',
            'last_name' => 'required|max:60',
            'plan_name' => 'required|max:80',
            'id_type' => 'required|max:40',
            'email' => 'email|max:120',
            'total_cable_meters' => 'required|numeric',
            'modem_cost' => 'required|numeric',
            'misc_fee' => 'required|numeric',
            'cable_fee' => 'required|numeric',
            'internet_fee' => 'required|numeric',
        ]);

        if (!$validation['valid']) {
            Session::flash('error', 'Subscriber update validation failed.');
            return $this->redirect('/subscribers');
        }

        if (!in_array($input['status'], self::ALLOWED_STATUSES, true)) {
            Session::flash('error', 'Invalid subscriber status.');
            return $this->redirect('/subscribers');
        }

        if (!in_array($input['id_type'], self::ALLOWED_ID_TYPES, true)) {
            Session::flash('error', 'Invalid ID type selected.');
            return $this->redirect('/subscribers');
        }

        if (!$this->isValidDueDayOverride((string) $input['due_day_override'])) {
            Session::flash('error', 'Due day override must be between 1 and 30.');
            return $this->redirect('/subscribers');
        }

        try {
            $input['id_photo_path'] = $this->processIdPhotoUpload($request->file('id_photo'), false);
            $this->subscribers->update((int) $input['subscriber_id'], $input, $this->actorUserId());
            Session::flash('success', 'Subscriber updated. ID: ' . (int) $input['subscriber_id']);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Subscriber update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/subscribers');
    }

    private function processIdPhotoUpload(?array $file, bool $required): ?string
    {
        if ($file === null || !array_key_exists('error', $file)) {
            if ($required) {
                throw new \RuntimeException('Photo of ID is required.');
            }

            return null;
        }

        $error = (int) $file['error'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new \RuntimeException('Photo of ID is required.');
            }

            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Failed to upload photo of ID.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new \RuntimeException('Invalid photo upload detected.');
        }

        if ($size <= 0 || $size > self::MAX_ID_PHOTO_BYTES) {
            throw new \RuntimeException('Photo of ID must be up to 5MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($tmpName) ?: '');

        if (!in_array($mime, self::ALLOWED_ID_PHOTO_MIME_TYPES, true)) {
            throw new \RuntimeException('Photo of ID must be JPG, PNG, or WEBP.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => '',
        };

        if ($extension === '') {
            throw new \RuntimeException('Unsupported photo file type.');
        }

        $directory = base_path('storage/uploads/id_photos');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create ID photo upload directory.');
        }

        $fileName = 'id_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = $directory . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new \RuntimeException('Failed to store uploaded ID photo.');
        }

        return 'storage/uploads/id_photos/' . $fileName;
    }

    private function isValidDueDayOverride(string $value): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return true;
        }

        if (!ctype_digit($trimmed)) {
            return false;
        }

        $day = (int) $trimmed;
        return $day >= 1 && $day <= 30;
    }

    /** @return array{name: string, status: string, address: string, activated_from: string, activated_to: string} */
    private function resolveMasterlistFilters(Request $request): array
    {
        $name = trim((string) $request->query('name', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $address = trim((string) $request->query('address', ''));
        $activatedFrom = $this->normalizeMasterlistDate(trim((string) $request->query('activated_from', '')));
        $activatedTo = $this->normalizeMasterlistDate(trim((string) $request->query('activated_to', '')));

        if ($activatedFrom !== '' && $activatedTo !== '' && $activatedFrom > $activatedTo) {
            [$activatedFrom, $activatedTo] = [$activatedTo, $activatedFrom];
        }

        if ($status === 'all') {
            $status = '';
        }

        $statusOptions = self::ALLOWED_STATUSES;
        if ($status !== '' && !in_array($status, $statusOptions, true)) {
            $status = '';
        }

        return [
            'name' => $name,
            'status' => $status,
            'address' => $address,
            'activated_from' => $activatedFrom,
            'activated_to' => $activatedTo,
        ];
    }

    private function normalizeMasterlistDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $value) {
            return '';
        }

        return $value;
    }

    private function sanitizeExportCell(string $value): string
    {
        $normalized = str_replace(["\t", "\r", "\n"], ' ', $value);
        $trimmed = trim($normalized);
        if ($trimmed === '') {
            return '-';
        }

        return $trimmed;
    }

    private function normalizeActivationDate(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $trimmed) {
            return null;
        }

        $today = new \DateTimeImmutable('today');
        if ($date > $today) {
            return null;
        }

        $dayOfMonth = (int) $date->format('d');
        if ($dayOfMonth > 30) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    public function delete(Request $request)
    {
        $subscriberId = (int) $request->input('subscriber_id', 0);

        if ($subscriberId <= 0) {
            Session::flash('error', 'Invalid subscriber delete request.');
            return $this->redirect('/subscribers');
        }

        try {
            $this->subscribers->delete($subscriberId, $this->actorUserId());
            Session::flash('success', 'Subscriber deleted. ID: ' . $subscriberId);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Subscriber delete failed: ' . $exception->getMessage());
        }

        return $this->redirect('/subscribers');
    }

    public function updateStatus(Request $request)
    {
        $role = Session::get('auth.role');
        if (!is_string($role) || !in_array($role, ['admin', 'supervisor'], true)) {
            Session::flash('error', 'You are not allowed to change subscriber status.');
            return $this->redirect('/subscribers');
        }

        $subscriberId = (int) $request->input('subscriber_id', 0);
        $status = strtolower(trim((string) $request->input('status', '')));

        if ($subscriberId <= 0) {
            Session::flash('error', 'Invalid subscriber status update request.');
            return $this->redirect('/subscribers');
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            Session::flash('error', 'Invalid subscriber status.');
            return $this->redirect('/subscribers');
        }

        try {
            $this->subscribers->updateStatus($subscriberId, $status, $this->actorUserId());
            Session::flash('success', 'Subscriber status updated to ' . $status . '.');
        } catch (\Throwable $exception) {
            Session::flash('error', 'Subscriber status update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/subscribers');
    }
}
