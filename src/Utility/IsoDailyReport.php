<?php
declare(strict_types=1);

namespace App\Utility;

use Cake\Core\Configure;
use Cake\ORM\TableRegistry;
use RuntimeException;

/**
 * Morning email for the director: open non-conformances and what closed yesterday.
 */
class IsoDailyReport
{
    public static function recipient(): string
    {
        $to = trim((string)Configure::read('Iso.dailyReportTo'));
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Set Iso.dailyReportTo in config/app.php to the director email address.');
        }

        return $to;
    }

    /**
     * @return array{subject: string, html: string, open: int, closed: int}
     */
    public static function build(): array
    {
        $ncrs = TableRegistry::getTableLocator()->get('IsoNonconformances')->find()
            ->orderBy(['IsoNonconformances.id' => 'DESC'])
            ->all();
        $actions = [];
        foreach (TableRegistry::getTableLocator()->get('IsoActions')->find() as $action) {
            $actions[(int)$action->nonconformance_id][] = $action;
        }

        $openRows = [];
        $closedRows = [];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        foreach ($ncrs as $row) {
            $status = (string)$row->status;
            $modified = self::stamp($row->modified);
            if ($status === 'closed') {
                if ($modified !== null && date('Y-m-d', $modified) === $yesterday) {
                    $closedRows[] = $row;
                }
                continue;
            }
            $openRows[] = $row;
        }

        $containers = TableRegistry::getTableLocator()->get('IsoContainers')->find()
            ->orderBy(['IsoContainers.dispatched_on' => 'ASC', 'IsoContainers.id' => 'ASC'])
            ->all()
            ->toList();

        $today = date('d M Y');
        $subject = 'KodexCC daily report — ' . $today;
        $html = self::html($today, $openRows, $closedRows, $actions, $containers);

        return [
            'subject' => $subject,
            'html' => $html,
            'open' => count($openRows),
            'closed' => count($closedRows),
        ];
    }

    /**
     * @param list<object> $openRows
     * @param list<object> $closedRows
     * @param array<int, list<object>> $actions
     * @param list<object> $containers
     */
    private static function html(string $today, array $openRows, array $closedRows, array $actions, array $containers): string
    {
        $body = '<p style="margin:0 0 12px;">Good morning. This is the non-conformance position for <strong>' . self::e($today) . '</strong>.</p>';
        $body .= '<p style="margin:0 0 6px;font-weight:700;">Still open (' . count($openRows) . ')</p>';
        $body .= $openRows === []
            ? '<p style="margin:0 0 16px;">Nothing is waiting.</p>'
            : self::table($openRows, $actions, true);
        $body .= '<p style="margin:16px 0 6px;font-weight:700;">Closed yesterday (' . count($closedRows) . ')</p>';
        $body .= $closedRows === []
            ? '<p style="margin:0 0 16px;">Nothing was closed yesterday.</p>'
            : self::table($closedRows, $actions, false);
        $body .= self::containerSummary($containers);

        return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#eef2f6;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f6;padding:28px 12px;"><tr><td align="center">'
            . '<table role="presentation" width="760" cellpadding="0" cellspacing="0" style="width:760px;max-width:760px;background:#ffffff;border-radius:16px;">'
            . '<tr><td style="background:#07111f;padding:18px 28px;"><img src="https://kodexcc.com/img/kodex-logo.png" alt="Kodex" height="48" style="display:block;height:48px;border:0;"></td></tr>'
            . '<tr><td style="padding:28px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#111827;">' . $body . '</td></tr>'
            . '<tr><td style="padding:0 28px 28px;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6b7280;">Sent automatically each morning to the director.</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /**
     * @param list<object> $rows
     * @param array<int, list<object>> $actions
     */
    private static function table(array $rows, array $actions, bool $running): string
    {
        $html = '<table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;">'
            . '<tr style="background:#f3f4f6;text-align:left;">'
            . '<th>NCR</th><th>Department</th><th>Raised</th><th>Timer</th><th>Status</th><th>Corrective action</th></tr>';
        foreach ($rows as $row) {
            $raised = self::stamp($row->created);
            $tasks = $actions[(int)$row->id] ?? [];
            $taskText = $tasks === [] ? 'None yet' : self::taskLine($tasks);
            $html .= '<tr style="border-top:1px solid #e5e7eb;vertical-align:top;">'
                . '<td>' . self::e((string)$row->ncr_no) . '</td>'
                . '<td>' . self::e((string)$row->department) . '</td>'
                . '<td>' . ($raised ? self::e(date('d M Y h:i A', $raised)) : '') . '</td>'
                . '<td>' . self::e(self::timer($raised, (string)$row->status, self::stamp($row->modified))) . '</td>'
                . '<td>' . self::e((string)$row->status === 'closed' ? 'Closed' : 'Open') . '</td>'
                . '<td>' . $taskText . '</td>'
                . '</tr>';
        }
        $html .= '</table>';
        if (!$running) {
            return $html;
        }

        return $html;
    }

    /**
     * @param list<object> $tasks
     */
    private static function taskLine(array $tasks): string
    {
        $parts = [];
        foreach ($tasks as $task) {
            $parts[] = self::e((string)$task->action_no)
                . ' · ' . self::e((string)$task->owner_name)
                . ' · ' . self::e((string)$task->status);
        }

        return implode('<br>', $parts);
    }

    private static function timer(?int $raised, string $status, ?int $modified): string
    {
        if ($raised === null) {
            return '';
        }
        $end = $status === 'closed' ? ($modified ?? $raised) : time();
        $seconds = max(0, $end - $raised);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);
        if ($days > 0) {
            return $days . ' day' . ($days === 1 ? '' : 's') . ($hours > 0 ? ' ' . $hours . ' hr' : '');
        }
        if ($hours > 0) {
            return $hours . ' hr' . ($mins > 0 ? ' ' . $mins . ' min' : '');
        }

        return max(1, $mins) . ' min';
    }

    private static function stamp(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_object($value) && method_exists($value, 'getTimestamp')) {
            return $value->getTimestamp();
        }
        $ts = strtotime((string)$value);

        return $ts ?: null;
    }

    /**
     * @param list<object> $containers
     */
    private static function containerSummary(array $containers): string
    {
        $counts = ContainerSummary::counts($containers);
        $pills = [
            'wait' => 'background:#fff3df;color:#c2410c;',
            'late' => 'background:#fdecec;color:#b91c1c;',
            'soon' => 'background:#e5f8ee;color:#15803d;',
            'info' => 'background:#e7f0ff;color:#1d4ed8;',
        ];
        $html = '<p style="margin:28px 0 0;font-size:28px;line-height:1.1;font-weight:800;color:#102a56;">Daily container summary</p>';
        $html .= '<p style="margin:6px 0 14px;color:#64748b;">' . self::e(date('d F Y')) . '</p>';
        $html .= '<table width="100%" cellpadding="0" cellspacing="8" style="border-collapse:separate;"><tr>';
        foreach ([
            [$counts['active'], 'ACTIVE', '#e7f0ff'],
            [$counts['arriving'], 'ARRIVING SOON', '#e5f8ee'],
            [$counts['delayed'], 'DELAYED', '#fdecec'],
            [$counts['missing'], 'ETA MISSING', '#fff3df'],
        ] as [$count, $label, $color]) {
            $html .= '<td width="25%" style="background:' . $color . ';border-radius:14px;text-align:center;padding:14px 8px;">'
                . '<div style="font-size:28px;font-weight:800;color:#102a56;">' . (int)$count . '</div>'
                . '<div style="font-size:11px;font-weight:800;letter-spacing:.04em;">' . $label . '</div></td>';
        }
        $html .= '</tr></table>';
        $html .= '<table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:13px;margin-top:8px;">'
            . '<tr style="background:#f7fafc;text-align:left;color:#334155;">'
            . '<th>Container / Customer</th><th>To</th><th>Left factory</th><th>Port ETA</th><th>Delivery ETA</th><th>Update</th></tr>';
        $active = 0;
        $attention = [];
        $yesterday = [];
        foreach ($containers as $row) {
            if (ContainerSummary::deliveredYesterday($row)) {
                $yesterday[] = $row;
            }
            if (ContainerSummary::delivered($row)) {
                continue;
            }
            $active++;
            $line = ContainerSummary::attention($row);
            if ($line !== '') {
                $attention[] = (string)$row->container_no . ' — ' . $line;
            }
            $tone = ContainerSummary::tone($row);
            $updated = ContainerSummary::updatedAt($row);
            $html .= '<tr style="border-top:1px solid #eef2f7;vertical-align:top;">'
                . '<td><strong>' . self::e((string)$row->container_no) . '</strong><br>' . self::e((string)$row->customer)
                . ($updated !== '' ? '<br><span style="color:#64748b;font-size:11px;">Last update: ' . self::e($updated) . '</span>' : '')
                . '</td>'
                . '<td>' . self::e((string)$row->destination) . '</td>'
                . '<td>' . self::e(ContainerSummary::showDate($row->dispatched_on)) . '</td>'
                . '<td>' . self::e(ContainerSummary::showDate($row->port_eta ?? '')) . '</td>'
                . '<td>' . self::e(ContainerSummary::showDate($row->delivery_eta ?? '')) . '</td>'
                . '<td><span style="display:inline-block;border-radius:999px;padding:4px 8px;font-weight:700;font-size:12px;' . ($pills[$tone] ?? $pills['info']) . '">'
                . self::e(ContainerSummary::updateLabel($row)) . '</span></td></tr>';
        }
        if ($active === 0) {
            $html .= '<tr><td colspan="6">No containers are in transit.</td></tr>';
        }
        $html .= '</table>';
        $html .= '<table width="100%" cellpadding="12" cellspacing="0" style="margin-top:12px;background:#fff6e5;border-radius:14px;"><tr><td>'
            . '<strong>Needs attention</strong><br>'
            . ($attention === [] ? 'Nothing needs attention.' : implode('<br>', array_map([self::class, 'e'], $attention)))
            . '</td></tr></table>';
        $delivered = '<strong>Delivered yesterday: ' . count($yesterday) . ' container' . (count($yesterday) === 1 ? '' : 's') . '</strong>';
        if ($yesterday !== []) {
            $lines = [];
            foreach ($yesterday as $row) {
                $lines[] = self::e((string)$row->container_no) . ' — ' . self::e((string)$row->destination)
                    . ' — ' . self::e(ContainerTransit::label((int)$row->days_taken));
            }
            $delivered .= '<br>' . implode('<br>', $lines);
        }
        $html .= '<table width="100%" cellpadding="12" cellspacing="0" style="margin-top:8px;background:#e8f8ef;border-radius:14px;"><tr><td>' . $delivered . '</td></tr></table>';
        $html .= '<p style="margin:14px 0 0;color:#64748b;font-size:12px;text-align:center;">Port ETA is arrival at the port. Delivery ETA is arrival at the customer.</p>';

        return $html;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
