<?php

class ProgressionEngine
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? (new Database())->connect();
    }

    public function updateStreak(): array
    {
        $today = date("Y-m-d");
        $completedDates = $this->db->query("
            SELECT challenge_date
            FROM daily_challenges
            WHERE completed = 1
            GROUP BY challenge_date
            ORDER BY challenge_date ASC
        ")->fetchAll(PDO::FETCH_COLUMN);

        $longest = 0;
        $running = 0;
        $previousDate = null;

        foreach ($completedDates as $completedDate) {
            if (
                $previousDate !== null
                && date("Y-m-d", strtotime($previousDate . " +1 day")) === $completedDate
            ) {
                $running++;
            } else {
                $running = 1;
            }

            $longest = max($longest, $running);
            $previousDate = $completedDate;
        }

        $current = 0;
        $completedDateLookup = array_fill_keys($completedDates, true);
        $cursor = isset($completedDateLookup[$today])
            ? $today
            : date("Y-m-d", strtotime($today . " -1 day"));

        while (isset($completedDateLookup[$cursor])) {
            $current++;
            $cursor = date("Y-m-d", strtotime($cursor . " -1 day"));
        }

        $lastCompletedDate = $completedDates
            ? $completedDates[count($completedDates) - 1]
            : null;

        $stmt = $this->db->prepare("
            UPDATE streaks
            SET current_streak = ?, longest_streak = ?, last_completed_date = ?
            WHERE user_id = 1
        ");
        $stmt->execute([$current, $longest, $lastCompletedDate]);

        return [
            "current" => $current,
            "longest" => $longest,
            "completedToday" => isset($completedDateLookup[$today]),
            "lastCompletedDate" => $lastCompletedDate
        ];
    }
}
