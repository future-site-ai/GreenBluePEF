<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\Service;
use App\Entity\Study;
use App\Entity\StudyType;

/**
 * Builds data for comparing submitted studies that share the same service and study type:
 * timeline (date ranges), KPI totals, and per–question-category breakdown for charts.
 */
final class StudyTimelineComparisonBuilder
{
    public function __construct(
        private readonly StudyReportBuilder $studyReportBuilder,
    ) {
    }

    /**
     * @param list<Study> $studies
     *
     * @return array{
     *   service: array{id: int|null, name: string},
     *   studyType: array{id: int|null, name: string, code: string},
     *   impactUnits: list<string>,
     *   combinedGrandTotal: float,
     *   studies: list<array{
     *     id: int,
     *     name: string,
     *     label: string,
     *     region: string,
     *     start: string,
     *     end: string,
     *     startMs: float,
     *     endMs: float,
     *     grandTotal: float,
     *     categories: list<array{name: string, total: float}>
     *   }>,
     *   categoryNames: list<string>,
     *   chartGroupedBar: array{labels: list<string>, datasets: list<array{label: string, data: list<float>, backgroundColor: string}>},
     *   timelineSeries: list<array{x: string, y: list<float>, fillColor: string}>,
     *   dateSpan: array{start: ?string, end: ?string},
     *   perCategoryBarCharts: list<array{categoryName: string, labels: list<string>, data: list<float>}>,
     *   studyBarColors: list<string>
     * }|null
     */
    public function build(array $studies): ?array
    {
        if ($studies === []) {
            return null;
        }

        $first = $studies[0];
        $service = $first->getService();
        $studyType = $first->getStudyType();
        if (!$service instanceof Service || !$studyType instanceof StudyType) {
            return null;
        }

        $rows = [];
        $categoryNameSet = [];
        $impactUnits = [];

        foreach ($studies as $idx => $study) {
            $report = $this->studyReportBuilder->build($study);
            foreach ($report['impactCategoryUnits'] as $u) {
                $impactUnits[$u] = true;
            }

            $catTotals = [];
            foreach ($report['categories'] as $cat) {
                $name = $cat['categoryName'];
                $sum = 0.0;
                foreach ($cat['items'] as $item) {
                    $sum += $item['numericTotal'];
                }
                $catTotals[$name] = $sum;
                $categoryNameSet[$name] = true;
            }

            $start = $study->getStartDate();
            $end = $study->getEndDate();
            $startMs = $start ? (float) ($start->getTimestamp() * 1000) : 0.0;
            $endMs = $end ? (float) ($end->getTimestamp() * 1000) : 0.0;

            $label = $this->makeStudyLabel($study, $idx);
            $rows[] = [
                'id' => (int) $study->getId(),
                'name' => (string) $study->getName(),
                'label' => $label,
                'region' => $study->getRegion() !== null ? (string) $study->getRegion()->getName() : '—',
                'start' => $start ? $start->format('Y-m-d') : '',
                'end' => $end ? $end->format('Y-m-d') : '',
                'startMs' => $startMs,
                'endMs' => $endMs,
                'grandTotal' => $report['grandNumericTotal'],
                'categories' => array_map(
                    static fn (string $name, float $total): array => ['name' => $name, 'total' => $total],
                    array_keys($catTotals),
                    array_values($catTotals),
                ),
            ];
        }

        $categoryNames = array_keys($categoryNameSet);
        usort($categoryNames, 'strcasecmp');

        $combined = 0.0;
        foreach ($rows as $r) {
            $combined += $r['grandTotal'];
        }

        $palette = [
            '#166c95', '#1e8bc3', '#2dd4bf', '#f59e0b', '#8b5cf6', '#ec4899', '#22c55e', '#64748b',
        ];

        $datasets = [];
        foreach ($rows as $i => $r) {
            $byName = [];
            foreach ($r['categories'] as $c) {
                $byName[$c['name']] = $c['total'];
            }
            $data = [];
            foreach ($categoryNames as $cn) {
                $data[] = round($byName[$cn] ?? 0.0, 4);
            }
            $datasets[] = [
                'label' => $r['label'],
                'data' => $data,
                'backgroundColor' => $palette[$i % \count($palette)],
            ];
        }

        $timelineSeries = [];
        foreach ($rows as $i => $r) {
            if ($r['startMs'] > 0 && $r['endMs'] > 0) {
                $timelineSeries[] = [
                    'x' => $r['label'],
                    'y' => [$r['startMs'], $r['endMs']],
                    'fillColor' => $palette[$i % \count($palette)],
                ];
            }
        }

        $dateMin = null;
        $dateMax = null;
        foreach ($rows as $r) {
            if ($r['start'] !== '') {
                if ($dateMin === null || $r['start'] < $dateMin) {
                    $dateMin = $r['start'];
                }
            }
            if ($r['end'] !== '') {
                if ($dateMax === null || $r['end'] > $dateMax) {
                    $dateMax = $r['end'];
                }
            }
        }

        $studyBarColors = [];
        foreach (array_keys($rows) as $i) {
            $studyBarColors[] = $palette[$i % \count($palette)];
        }

        $perCategoryBarCharts = [];
        foreach ($categoryNames as $catName) {
            $labels = [];
            $data = [];
            foreach ($rows as $r) {
                $labels[] = $r['label'];
                $val = 0.0;
                foreach ($r['categories'] as $c) {
                    if ($c['name'] === $catName) {
                        $val = $c['total'];
                        break;
                    }
                }
                $data[] = round($val, 4);
            }
            $perCategoryBarCharts[] = [
                'categoryName' => $catName,
                'labels' => $labels,
                'data' => $data,
            ];
        }

        return [
            'service' => [
                'id' => $service->getId(),
                'name' => (string) $service->getName(),
            ],
            'studyType' => [
                'id' => $studyType->getId(),
                'name' => (string) $studyType->getName(),
                'code' => (string) ($studyType->getCode() ?? ''),
            ],
            'impactUnits' => array_keys($impactUnits),
            'combinedGrandTotal' => $combined,
            'studies' => $rows,
            'categoryNames' => $categoryNames,
            'chartGroupedBar' => [
                'labels' => $categoryNames,
                'datasets' => $datasets,
            ],
            'timelineSeries' => $timelineSeries,
            'dateSpan' => [
                'start' => $dateMin,
                'end' => $dateMax,
            ],
            'perCategoryBarCharts' => $perCategoryBarCharts,
            'studyBarColors' => $studyBarColors,
        ];
    }

    /**
     * @param list<Study> $submittedStudies
     *
     * @return list<array{serviceId: int, serviceName: string, studyTypeId: int, studyTypeName: string, studyCount: int}>
     */
    public function distinctServiceStudyTypeGroups(array $submittedStudies): array
    {
        $map = [];
        foreach ($submittedStudies as $study) {
            $srv = $study->getService();
            $st = $study->getStudyType();
            if ($srv === null || $st === null) {
                continue;
            }
            $sid = (int) $srv->getId();
            $tid = (int) $st->getId();
            $key = $sid . ':' . $tid;
            if (!isset($map[$key])) {
                $map[$key] = [
                    'serviceId' => $sid,
                    'serviceName' => (string) $srv->getName(),
                    'studyTypeId' => $tid,
                    'studyTypeName' => (string) $st->getName(),
                    'studyCount' => 0,
                ];
            }
            ++$map[$key]['studyCount'];
        }
        $list = array_values($map);
        usort(
            $list,
            static function (array $a, array $b): int {
                $c = strcasecmp($a['serviceName'], $b['serviceName']);

                return $c !== 0 ? $c : strcasecmp($a['studyTypeName'], $b['studyTypeName']);
            }
        );

        return $list;
    }

    private function makeStudyLabel(Study $study, int $index): string
    {
        $id = (int) ($study->getId() ?? 0);
        $prefix = $id > 0 ? '#' . $id . ' · ' : '';
        $name = (string) $study->getName();
        if ($name === '') {
            return $prefix !== '' ? $prefix . '—' : '#' . (string) ($index + 1);
        }
        $maxLen = 40;
        if (mb_strlen($name) > $maxLen) {
            $name = mb_substr($name, 0, $maxLen - 1) . '…';
        }

        return $prefix . $name;
    }
}
