<?php
declare(strict_types=1);

namespace App\Utility;

/**
 * Counts and labels for the container dashboard and the morning email.
 */
class ContainerSummary
{
    public static function delivered(object $row): bool
    {
        return (string)($row->status ?? '') === 'delivered';
    }

    public static function portEta(object $row): string
    {
        return ContainerTransit::date($row->port_eta ?? '');
    }

    public static function deliveryEta(object $row): string
    {
        return ContainerTransit::date($row->delivery_eta ?? '');
    }

    public static function etaMissing(object $row): bool
    {
        if (self::delivered($row)) {
            return false;
        }

        return self::portEta($row) === '' || self::deliveryEta($row) === '';
    }

    public static function delayed(object $row): bool
    {
        if (self::delivered($row)) {
            return false;
        }
        $today = date('Y-m-d');
        foreach ([self::portEta($row), self::deliveryEta($row)] as $date) {
            if ($date !== '' && $date < $today) {
                return true;
            }
        }

        return false;
    }

    public static function arrivingSoon(object $row): bool
    {
        if (self::delivered($row)) {
            return false;
        }
        $delivery = self::deliveryEta($row);
        if ($delivery === '') {
            return false;
        }
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime('+3 days'));

        return $delivery >= $today && $delivery <= $limit;
    }

    /**
     * @param list<object> $rows
     * @return array{active: int, arriving: int, delayed: int, missing: int}
     */
    public static function counts(array $rows): array
    {
        $counts = ['active' => 0, 'arriving' => 0, 'delayed' => 0, 'missing' => 0];
        foreach ($rows as $row) {
            if (self::delivered($row)) {
                continue;
            }
            $counts['active']++;
            if (self::arrivingSoon($row)) {
                $counts['arriving']++;
            }
            if (self::delayed($row)) {
                $counts['delayed']++;
            }
            if (self::etaMissing($row)) {
                $counts['missing']++;
            }
        }

        return $counts;
    }

    public static function updateLabel(object $row): string
    {
        if (self::delivered($row)) {
            return 'Delivered';
        }
        if (self::etaMissing($row)) {
            return 'Confirm ETA';
        }
        if (self::delayed($row)) {
            $today = date('Y-m-d');
            $overdue = 0;
            foreach ([self::portEta($row), self::deliveryEta($row)] as $date) {
                if ($date !== '' && $date < $today) {
                    $overdue = max($overdue, ContainerTransit::days($date, $today));
                }
            }

            return 'Overdue ' . ContainerTransit::label(max(1, $overdue));
        }
        $days = ContainerTransit::days(date('Y-m-d'), self::portEta($row));

        return ContainerTransit::label($days) . ' to port';
    }

    public static function tone(object $row): string
    {
        $label = self::updateLabel($row);
        if (str_starts_with($label, 'Confirm')) {
            return 'wait';
        }
        if (str_starts_with($label, 'Overdue')) {
            return 'late';
        }
        if (self::arrivingSoon($row)) {
            return 'soon';
        }

        return 'info';
    }

    public static function flags(object $row): string
    {
        $flags = ['active'];
        if (self::arrivingSoon($row)) {
            $flags[] = 'soon';
        }
        if (self::delayed($row)) {
            $flags[] = 'delayed';
        }
        if (self::etaMissing($row)) {
            $flags[] = 'missing';
        }

        return implode(' ', $flags);
    }

    public static function attention(object $row): string
    {
        if (self::etaMissing($row)) {
            return 'Logistics: confirm port arrival date.';
        }
        if (self::delayed($row)) {
            return 'Logistics: obtain revised ETA.';
        }

        return '';
    }

    public static function showDate(mixed $value): string
    {
        $date = ContainerTransit::date($value);
        if ($date === '') {
            return 'Pending';
        }

        return date('d M', strtotime($date));
    }

    public static function updatedAt(object $row): string
    {
        $value = $row->modified ?? '';
        if (is_object($value) && method_exists($value, 'format')) {
            return $value->format('d M, H:i');
        }
        $ts = strtotime((string)$value);

        return $ts ? date('d M, H:i', $ts) : '';
    }

    public static function deliveredYesterday(object $row): bool
    {
        if (!self::delivered($row)) {
            return false;
        }
        $date = ContainerTransit::date($row->delivered_on ?? '');

        return $date !== '' && $date === date('Y-m-d', strtotime('-1 day'));
    }
}
