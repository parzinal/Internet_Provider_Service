<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditService;
use PDO;
use Throwable;

final class WorkOrderController extends Controller
{
    private const ISSUE_OPTIONS = [
        'new_connection' => 'NEW CONNECTION',
        'reconnection' => 'RECONNECTION',
        'disconnection' => 'DISCONNECTION',
        'no_signal_catv' => 'NO SIGNAL CATV',
        'no_signal_internet' => 'NO SIGNAL INTERNET',
        'drop_line' => 'DROP LINE',
        'distribution_line' => 'DISTRIBUTION LINE',
        'power_supply' => 'POWER SUPPLY',
        'trunk_line' => 'TRUNK LINE',
        'active_dev' => 'ACTIVE DEV.',
        'slow_internet' => 'SLOW INTERNET',
        'modem' => 'MODEM',
        'fiber_connectors' => 'FIBER CONNECTORS',
        'coaxial_connectors' => 'COAXIAL CONNECTORS',
        'coupler' => 'COUPLER',
        'ftth_fiber_wire' => 'FTTH FIBER WIRE',
        'node_2m_line_extender' => 'NODE/2M/LINE EXTENDER',
        'straight_conn' => 'STRAIGHT CONN.',
    ];

    private const ISSUE_COLUMNS = [
        ['new_connection', 'reconnection', 'disconnection', 'no_signal_catv', 'no_signal_internet', 'drop_line'],
        ['distribution_line', 'power_supply', 'trunk_line', 'active_dev', 'slow_internet', 'modem'],
        ['fiber_connectors', 'coaxial_connectors', 'coupler', 'ftth_fiber_wire', 'node_2m_line_extender', 'straight_conn'],
    ];

    private PDO $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->audit = new AuditService();
    }

    public function index(Request $request)
    {
        $rows = $this->listRows();
        $activeTab = $this->normalizeTab((string) $request->query('tab', 'form'));

        return $this->view('workorders.index', [
            'rows' => $rows,
            'issue_options' => self::ISSUE_OPTIONS,
            'issue_columns' => self::ISSUE_COLUMNS,
            'today' => date('Y-m-d'),
            'active_tab' => $activeTab,
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function store(Request $request)
    {
        $payload = $this->validatedPayload($request);
        if ($payload === null) {
            return $this->redirect('/workorders?tab=form');
        }

        try {
            $workOrderId = $this->insert($payload);

            $this->audit->log(
                'work_order.created',
                'work_order',
                $workOrderId,
                [
                    'customer_name' => $payload['customer_name'],
                    'service_date' => $payload['service_date'],
                    'service_cable_tv' => $payload['service_cable_tv'],
                    'service_internet' => $payload['service_internet'],
                    'issue_items' => $payload['issue_items'],
                ],
                $this->actorUserId(),
                $request
            );

            Session::flash('success', 'Work order saved. ID: ' . $workOrderId);
            return $this->redirect('/workorders?tab=list');
        } catch (Throwable $exception) {
            Session::flash('error', 'Work order save failed: ' . $exception->getMessage());
            return $this->redirect('/workorders?tab=form');
        }
    }

    public function print(Request $request): Response
    {
        $idRaw = trim((string) $request->query('id', ''));
        if ($idRaw === '' || !ctype_digit($idRaw) || (int) $idRaw <= 0) {
            return Response::html('<h1>Invalid work order id.</h1>', 400);
        }

        $row = $this->findById((int) $idRaw);
        if ($row === null) {
            return Response::html('<h1>Work order not found.</h1>', 404);
        }

        return $this->view('workorders.print', [
            'row' => $row,
            'issue_options' => self::ISSUE_OPTIONS,
            'issue_columns' => self::ISSUE_COLUMNS,
        ]);
    }

    private function validatedPayload(Request $request): ?array
    {
        $customerName = trim((string) $request->input('customer_name', ''));
        $customerAddress = trim((string) $request->input('customer_address', ''));
        $customerPhone = trim((string) $request->input('customer_phone', ''));
        $serviceDateRaw = trim((string) $request->input('service_date', ''));
        $subscriberSignature = trim((string) $request->input('subscriber_signature_name', ''));
        $amountPaid = trim((string) $request->input('amount_paid', ''));
        $sketchNotes = trim((string) $request->input('sketch_notes', ''));
        $technicianName = trim((string) $request->input('technician_name', ''));

        if ($customerName === '') {
            Session::flash('error', 'Customer name is required.');
            return null;
        }

        if (mb_strlen($customerName) > 160) {
            Session::flash('error', 'Customer name must be at most 160 characters.');
            return null;
        }

        if ($customerAddress !== '' && mb_strlen($customerAddress) > 255) {
            Session::flash('error', 'Address must be at most 255 characters.');
            return null;
        }

        if ($customerPhone !== '' && mb_strlen($customerPhone) > 60) {
            Session::flash('error', 'Phone number must be at most 60 characters.');
            return null;
        }

        if ($serviceDateRaw === '' || !$this->isValidDate($serviceDateRaw)) {
            Session::flash('error', 'A valid service date is required.');
            return null;
        }

        if ($subscriberSignature !== '' && mb_strlen($subscriberSignature) > 160) {
            Session::flash('error', 'Subscriber signature name must be at most 160 characters.');
            return null;
        }

        if ($amountPaid !== '' && mb_strlen($amountPaid) > 60) {
            Session::flash('error', 'Amount value must be at most 60 characters.');
            return null;
        }

        if ($technicianName !== '' && mb_strlen($technicianName) > 160) {
            Session::flash('error', 'Technician name must be at most 160 characters.');
            return null;
        }

        if ($sketchNotes !== '' && mb_strlen($sketchNotes) > 2000) {
            Session::flash('error', 'Sketch notes must be at most 2000 characters.');
            return null;
        }

        $issueItems = $this->normalizeIssueItems($request->input('issue_items', []));

        try {
            $issueItemsJson = (string) json_encode($issueItems, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            Session::flash('error', 'Unable to save checklist items. Please try again.');
            return null;
        }

        return [
            'customer_name' => $customerName,
            'customer_address' => $customerAddress,
            'customer_phone' => $customerPhone,
            'service_date' => $serviceDateRaw,
            'service_cable_tv' => $request->input('service_cable_tv', '') === '1' ? 1 : 0,
            'service_internet' => $request->input('service_internet', '') === '1' ? 1 : 0,
            'issue_items' => $issueItems,
            'issue_items_json' => $issueItemsJson,
            'subscriber_signature_name' => $subscriberSignature,
            'amount_paid' => $amountPaid,
            'sketch_notes' => $sketchNotes,
            'technician_name' => $technicianName,
            'created_by' => $this->actorUserId() > 0 ? $this->actorUserId() : null,
        ];
    }

    private function insert(array $payload): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO work_orders (
                customer_name,
                customer_address,
                customer_phone,
                service_date,
                service_cable_tv,
                service_internet,
                issue_items_json,
                subscriber_signature_name,
                amount_paid,
                sketch_notes,
                technician_name,
                created_by,
                created_at,
                updated_at
            ) VALUES (
                :customer_name,
                :customer_address,
                :customer_phone,
                :service_date,
                :service_cable_tv,
                :service_internet,
                :issue_items_json,
                :subscriber_signature_name,
                :amount_paid,
                :sketch_notes,
                :technician_name,
                :created_by,
                NOW(),
                NOW()
            )'
        );

        $stmt->execute([
            'customer_name' => $payload['customer_name'],
            'customer_address' => $payload['customer_address'],
            'customer_phone' => $payload['customer_phone'],
            'service_date' => $payload['service_date'],
            'service_cable_tv' => $payload['service_cable_tv'],
            'service_internet' => $payload['service_internet'],
            'issue_items_json' => $payload['issue_items_json'],
            'subscriber_signature_name' => $payload['subscriber_signature_name'],
            'amount_paid' => $payload['amount_paid'],
            'sketch_notes' => $payload['sketch_notes'],
            'technician_name' => $payload['technician_name'],
            'created_by' => $payload['created_by'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function listRows(): array
    {
        try {
            $stmt = $this->db->query(
                'SELECT
                    id,
                    customer_name,
                    customer_phone,
                    service_date,
                    service_cable_tv,
                    service_internet,
                    issue_items_json,
                    technician_name,
                    created_at
                 FROM work_orders
                 ORDER BY id DESC
                 LIMIT 150'
            );

            $rows = $stmt->fetchAll();
            if (!is_array($rows)) {
                return [];
            }

            foreach ($rows as &$row) {
                $issueItems = $this->decodeIssueItems($row['issue_items_json'] ?? null);
                $row['issue_count'] = count($issueItems);
            }
            unset($row);

            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    private function findById(int $workOrderId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM work_orders WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $workOrderId]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return null;
            }

            $row['issue_items'] = $this->decodeIssueItems($row['issue_items_json'] ?? null);
            return $row;
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeIssueItems(mixed $rawItems): array
    {
        if (!is_array($rawItems)) {
            return [];
        }

        $allowed = array_fill_keys(array_keys(self::ISSUE_OPTIONS), true);
        $normalized = [];

        foreach ($rawItems as $rawItem) {
            if (!is_string($rawItem)) {
                continue;
            }

            $code = trim($rawItem);
            if ($code !== '' && isset($allowed[$code])) {
                $normalized[$code] = true;
            }
        }

        return array_keys($normalized);
    }

    private function decodeIssueItems(mixed $rawJson): array
    {
        if (!is_string($rawJson) || $rawJson === '') {
            return [];
        }

        try {
            $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        return $this->normalizeIssueItems($decoded);
    }

    private function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year);
    }

    private function normalizeTab(string $tab): string
    {
        return in_array($tab, ['form', 'list'], true) ? $tab : 'form';
    }
}
