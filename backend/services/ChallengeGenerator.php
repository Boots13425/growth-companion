<?php

class ChallengeGenerator
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? (new Database())->connect();
    }

    public function generateToday(): array
    {
        return $this->generateForDate(date("Y-m-d"));
    }

    public function generateForDate(string $challengeDate): array
    {
        $date = DateTimeImmutable::createFromFormat("!Y-m-d", $challengeDate);
        if (!$date || $date->format("Y-m-d") !== $challengeDate) {
            throw new InvalidArgumentException("Challenge date must use YYYY-MM-DD format.");
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM daily_challenges WHERE challenge_date = ?");
        $stmt->execute([$challengeDate]);

        if ((int)$stmt->fetchColumn() > 0) {
            return [];
        }

        $journeyDay = $this->getJourneyDay($challengeDate);
        $level = $this->getAdaptiveLevel($journeyDay, $challengeDate);
        $dailyCount = (int)$this->db
            ->query("SELECT daily_challenge_count FROM companion_profile WHERE id = 1")
            ->fetchColumn();
        $dailyCount = max(1, min(5, $dailyCount ?: 3));

        $stmt = $this->db->prepare("
            SELECT *
            FROM challenge_templates
            WHERE active = 1 AND min_level <= ?
            ORDER BY category, min_level, id
        ");
        $stmt->execute([$level]);
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $selected = $this->selectBalancedTemplates($templates, $journeyDay, $dailyCount, $level);

        $generated = [];

        foreach ($selected as $template) {
            $target = $this->getProgressionValue($template, $level);

            $stmt = $this->db->prepare("
                INSERT INTO daily_challenges (challenge_date, template_id, target_value, completed)
                VALUES (?, ?, ?, 0)
            ");

            $stmt->execute([$challengeDate, $template["id"], $target]);

            $generated[] = [
                "templateId" => (int)$template["id"],
                "title" => $template["title"],
                "target" => $target,
                "level" => $level
            ];
        }

        return $generated;
    }

    private function getJourneyDay(string $today): int
    {
        $startedOn = $this->db
            ->query("SELECT journey_started_on FROM companion_profile WHERE id = 1")
            ->fetchColumn();

        if (!$startedOn) {
            return 1;
        }

        $start = new DateTimeImmutable((string)$startedOn);
        $current = new DateTimeImmutable($today);

        return max(1, (int)$start->diff($current)->days + 1);
    }

    private function getAdaptiveLevel(int $journeyDay, string $challengeDate): int
    {
        $level = match (true) {
            $journeyDay <= 7 => 1,
            $journeyDay <= 21 => 2,
            $journeyDay <= 45 => 3,
            $journeyDay <= 90 => 4,
            default => 5
        };

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS assigned, SUM(completed = 1) AS completed
            FROM daily_challenges
            WHERE challenge_date >= DATE_SUB(?, INTERVAL 7 DAY)
              AND challenge_date < ?
        ");
        $stmt->execute([$challengeDate, $challengeDate]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $assigned = (int)($stats["assigned"] ?? 0);
        $completed = (int)($stats["completed"] ?? 0);

        if ($assigned >= 6 && ($completed / $assigned) < 0.5) {
            $level--;
        }

        return max(1, min(5, $level));
    }

    private function selectBalancedTemplates(
        array $templates,
        int $journeyDay,
        int $count,
        int $level
    ): array
    {
        $byCategory = [];
        foreach ($templates as $template) {
            $byCategory[$template["category"]][] = $template;
        }

        $categoryOrder = ["wellness", "growth", "mindfulness", "knowledge", "experience"];
        $selected = [];
        $levelCaps = [
            $level,
            min(3, max(1, $level - 1)),
            1
        ];

        for ($offset = 0; count($selected) < $count && $offset < count($categoryOrder); $offset++) {
            $category = $categoryOrder[($journeyDay - 1 + $offset) % count($categoryOrder)];
            $slot = count($selected);
            $levelCap = $levelCaps[$slot] ?? 2;
            $pool = array_values(array_filter(
                $byCategory[$category] ?? [],
                static fn(array $template): bool => (int)$template["min_level"] <= $levelCap
            ));

            if (!$pool) {
                continue;
            }

            $rotation = intdiv($journeyDay - 1, count($categoryOrder));
            $selected[] = $pool[$rotation % count($pool)];
        }

        if (count($selected) < $count) {
            foreach ($templates as $template) {
                $alreadySelected = array_filter(
                    $selected,
                    static fn(array $item): bool => $item["id"] === $template["id"]
                );

                if (!$alreadySelected) {
                    $selected[] = $template;
                }

                if (count($selected) === $count) {
                    break;
                }
            }
        }

        return $selected;
    }

    private function getProgressionValue(array $template, int $level): int
    {
        $steps = max(0, $level - (int)$template["min_level"]);
        $target = (int)$template["base_target"] + ($steps * (int)$template["target_step"]);

        return min((int)$template["max_target"], $target);
    }
}
