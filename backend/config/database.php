<?php

require_once __DIR__ . "/app.php";

class Database
{
    private string $host = "sql207.infinityfree.com";
    private string $db_name = "if0_42270423_growth_companion";
    private string $username = "if0_42270423";
    private string $password = "FggjD6micG40j6t";

    public ?PDO $conn = null;

    public function connect(): PDO
    {
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->initializeSchema();

        } catch (PDOException $e) {
            http_response_code(500);
            header("Content-Type: application/json");
            echo json_encode([
                "success" => false,
                "message" => "Database error: " . $e->getMessage()
            ]);
            exit;
        }

        return $this->conn;
    }

    private function initializeSchema(): void
    {
        $statements = [
            "CREATE TABLE IF NOT EXISTS challenge_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(150) NOT NULL,
                description TEXT NOT NULL,
                category VARCHAR(50) NOT NULL,
                difficulty VARCHAR(20) NOT NULL DEFAULT 'easy',
                target_unit VARCHAR(50) NOT NULL DEFAULT 'times',
                base_target INT NOT NULL DEFAULT 1,
                target_step INT NOT NULL DEFAULT 1,
                max_target INT NOT NULL DEFAULT 1,
                min_level INT NOT NULL DEFAULT 1,
                active TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS daily_challenges (
                id INT AUTO_INCREMENT PRIMARY KEY,
                challenge_date DATE NOT NULL,
                template_id INT NOT NULL,
                target_value INT NOT NULL DEFAULT 1,
                completed TINYINT(1) NOT NULL DEFAULT 0,
                completed_at DATETIME NULL,
                UNIQUE KEY unique_daily_challenge (challenge_date, template_id),
                CONSTRAINT fk_daily_template FOREIGN KEY (template_id)
                    REFERENCES challenge_templates(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS identity_traits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS trait_progress (
                id INT AUTO_INCREMENT PRIMARY KEY,
                trait_id INT NOT NULL,
                points INT NOT NULL DEFAULT 0,
                UNIQUE KEY unique_trait_progress (trait_id),
                CONSTRAINT fk_progress_trait FOREIGN KEY (trait_id)
                    REFERENCES identity_traits(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS challenge_trait_rewards (
                template_id INT NOT NULL,
                trait_id INT NOT NULL,
                points_awarded INT NOT NULL DEFAULT 10,
                PRIMARY KEY (template_id, trait_id),
                CONSTRAINT fk_reward_template FOREIGN KEY (template_id)
                    REFERENCES challenge_templates(id) ON DELETE CASCADE,
                CONSTRAINT fk_reward_trait FOREIGN KEY (trait_id)
                    REFERENCES identity_traits(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS streaks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL DEFAULT 1,
                current_streak INT NOT NULL DEFAULT 0,
                longest_streak INT NOT NULL DEFAULT 0,
                last_completed_date DATE NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS achievements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(150) NOT NULL,
                description TEXT NOT NULL,
                badge VARCHAR(20) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS user_achievements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                achievement_id INT NOT NULL,
                unlocked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_user_achievement (achievement_id),
                CONSTRAINT fk_user_achievement FOREIGN KEY (achievement_id)
                    REFERENCES achievements(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS companion_profile (
                id INT PRIMARY KEY,
                journey_started_on DATE NOT NULL,
                daily_challenge_count INT NOT NULL DEFAULT 3
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];

        foreach ($statements as $statement) {
            $this->conn->exec($statement);
        }

        $this->ensureExistingSchemaColumns();
        $this->seedStarterData();
    }

    private function ensureExistingSchemaColumns(): void
    {
        $this->ensureColumns("challenge_templates", [
            "description" => "TEXT NOT NULL",
            "category" => "VARCHAR(50) NOT NULL DEFAULT 'growth'",
            "difficulty" => "VARCHAR(20) NOT NULL DEFAULT 'easy'",
            "target_unit" => "VARCHAR(50) NOT NULL DEFAULT 'times'",
            "base_target" => "INT NOT NULL DEFAULT 1",
            "target_step" => "INT NOT NULL DEFAULT 1",
            "max_target" => "INT NOT NULL DEFAULT 1",
            "min_level" => "INT NOT NULL DEFAULT 1",
            "active" => "TINYINT(1) NOT NULL DEFAULT 1"
        ]);

        $this->ensureColumns("daily_challenges", [
            "challenge_date" => "DATE NOT NULL",
            "template_id" => "INT NOT NULL",
            "target_value" => "INT NOT NULL DEFAULT 1",
            "completed" => "TINYINT(1) NOT NULL DEFAULT 0",
            "completed_at" => "DATETIME NULL"
        ]);

        $this->ensureColumns("identity_traits", [
            "description" => "TEXT NOT NULL"
        ]);

        $this->ensureColumns("trait_progress", [
            "trait_id" => "INT NOT NULL",
            "points" => "INT NOT NULL DEFAULT 0"
        ]);

        $this->ensureColumns("challenge_trait_rewards", [
            "points_awarded" => "INT NOT NULL DEFAULT 10"
        ]);

        $this->ensureColumns("streaks", [
            "user_id" => "INT NOT NULL DEFAULT 1",
            "current_streak" => "INT NOT NULL DEFAULT 0",
            "longest_streak" => "INT NOT NULL DEFAULT 0",
            "last_completed_date" => "DATE NULL"
        ]);

        $this->ensureColumns("achievements", [
            "description" => "TEXT NOT NULL",
            "badge" => "VARCHAR(20) NOT NULL DEFAULT '*'"
        ]);

        $this->ensureColumns("user_achievements", [
            "achievement_id" => "INT NOT NULL",
            "unlocked_at" => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP"
        ]);

        $this->ensureColumns("companion_profile", [
            "journey_started_on" => "DATE NOT NULL",
            "daily_challenge_count" => "INT NOT NULL DEFAULT 3"
        ]);
    }

    private function ensureColumns(string $tableName, array $columns): void
    {
        foreach ($columns as $name => $definition) {
            if (!$this->columnExists($tableName, $name)) {
                $this->conn->exec("ALTER TABLE {$tableName} ADD COLUMN {$name} {$definition}");
            }
        }
    }

    private function columnExists(string $tableName, string $columnName): bool
    {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ");
        $stmt->execute([$this->db_name, $tableName, $columnName]);

        return (int)$stmt->fetchColumn() > 0;
    }

    private function seedStarterData(): void
    {
        $this->conn->exec("
            INSERT INTO challenge_templates
                (id, title, description, category, difficulty, target_unit, base_target, target_step, max_target, min_level, active)
            VALUES
                (1, 'Mindful walk', 'Walk for {target} {unit} without checking your phone. Notice your surroundings.', 'mindfulness', 'easy', 'minutes', 5, 2, 20, 1, 1),
                (2, 'Focused learning', 'Spend {target} {unit} reading, studying, or practicing one useful skill.', 'knowledge', 'easy', 'minutes', 10, 5, 35, 1, 1),
                (3, 'Plan tomorrow', 'Write down your top {target} {unit} for tomorrow.', 'growth', 'easy', 'priorities', 1, 1, 3, 1, 1),
                (4, 'Hydration check', 'Drink {target} extra {unit} of water today.', 'wellness', 'easy', 'glasses', 1, 1, 4, 1, 1),
                (5, 'Small-space reset', 'Tidy one small space for {target} {unit}. Stop when the timer ends.', 'growth', 'easy', 'minutes', 2, 2, 10, 1, 1),
                (6, 'Quiet breathing', 'Sit comfortably and follow your breathing for {target} {unit}.', 'mindfulness', 'easy', 'minutes', 2, 1, 10, 1, 1),
                (7, 'Gratitude note', 'Write down {target} specific {unit} you appreciate today.', 'mindfulness', 'easy', 'things', 1, 1, 5, 1, 1),
                (8, 'Reach out', 'Send a thoughtful message to {target} {unit} you care about.', 'experience', 'easy', 'person', 1, 0, 1, 1, 1),

                (9, 'Movement break', 'Move your body intentionally for {target} {unit}: walk, stretch, or exercise.', 'wellness', 'medium', 'minutes', 10, 5, 30, 2, 1),
                (10, 'Distraction-free focus', 'Work on one meaningful task for {target} {unit} with notifications off.', 'growth', 'medium', 'minutes', 15, 5, 40, 2, 1),
                (11, 'Recall what you learned', 'After learning, write {target} key {unit} from memory.', 'knowledge', 'medium', 'ideas', 2, 1, 5, 2, 1),
                (12, 'Evening reflection', 'Reflect for {target} {unit}: what worked, what did not, and what to adjust.', 'mindfulness', 'medium', 'minutes', 5, 2, 15, 2, 1),
                (13, 'Do the delayed task', 'Finish one useful task you have been postponing for at least {target} {unit}.', 'growth', 'medium', 'days', 1, 0, 1, 2, 1),
                (14, 'Try a small novelty', 'Spend {target} {unit} trying a new route, recipe, tool, or activity.', 'experience', 'medium', 'minutes', 10, 5, 30, 2, 1),

                (15, 'Deep work session', 'Give one important project {target} focused {unit}. Take a short break afterward.', 'growth', 'medium', 'minutes', 25, 5, 50, 3, 1),
                (16, 'Practice deliberately', 'Practice a weak part of a skill for {target} focused {unit}.', 'knowledge', 'medium', 'minutes', 15, 5, 40, 3, 1),
                (17, 'Screen-free wind-down', 'Avoid non-essential screens for the final {target} {unit} before sleep.', 'wellness', 'medium', 'minutes', 20, 10, 60, 3, 1),
                (18, 'Meaningful conversation', 'Have a present, unhurried conversation for at least {target} {unit}.', 'experience', 'medium', 'minutes', 10, 5, 30, 3, 1),
                (19, 'Name and reframe', 'Write down {target} difficult {unit}, then add a balanced response to each.', 'mindfulness', 'medium', 'thoughts', 1, 1, 3, 3, 1),

                (20, 'Complete a personal milestone', 'Move one important personal goal forward with {target} focused {unit}.', 'growth', 'hard', 'minutes', 30, 10, 60, 4, 1),
                (21, 'Teach what you know', 'Explain one useful idea to someone, or write a {target}-{unit} explanation.', 'knowledge', 'hard', 'sentence', 3, 1, 6, 4, 1),
                (22, 'Long restorative movement', 'Walk, stretch, or exercise at a sustainable pace for {target} {unit}.', 'wellness', 'hard', 'minutes', 25, 5, 45, 4, 1),
                (23, 'Choose courage', 'Take {target} meaningful {unit} you have avoided because it felt uncomfortable.', 'experience', 'hard', 'action', 1, 0, 1, 4, 1),
                (24, 'Weekly life review', 'Review the past week for {target} {unit} and choose one adjustment for the next.', 'mindfulness', 'hard', 'minutes', 15, 5, 30, 4, 1),

                (25, 'Create something useful', 'Spend {target} focused {unit} making something that can help you or another person.', 'experience', 'hard', 'minutes', 30, 10, 60, 5, 1),
                (26, 'Personal standard day', 'Keep one important promise to yourself for the full day and record {target} {unit} about it.', 'growth', 'hard', 'sentence', 2, 1, 5, 5, 1),
                (27, 'Knowledge synthesis', 'Connect ideas from two sources in a {target}-{unit} written summary.', 'knowledge', 'hard', 'sentence', 4, 1, 8, 5, 1)
            ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                description = VALUES(description),
                category = VALUES(category),
                difficulty = VALUES(difficulty),
                target_unit = VALUES(target_unit),
                base_target = VALUES(base_target),
                target_step = VALUES(target_step),
                max_target = VALUES(max_target),
                min_level = VALUES(min_level),
                active = VALUES(active)
        ");

        $this->conn->exec("
            INSERT IGNORE INTO identity_traits (id, name, description)
            VALUES
                (1, 'Consistency', 'Showing up regularly, even when progress feels small.'),
                (2, 'Curiosity', 'Staying open to learning and new perspectives.'),
                (3, 'Mindfulness', 'Being present and intentional in everyday moments.')
        ");

        $this->conn->exec("
            INSERT IGNORE INTO trait_progress (trait_id, points)
            VALUES (1, 35), (2, 20), (3, 45)
        ");

        $this->conn->exec("
            INSERT IGNORE INTO challenge_trait_rewards (template_id, trait_id, points_awarded)
            VALUES
                (1, 3, 8), (2, 2, 8), (3, 1, 8), (4, 1, 8), (5, 1, 8),
                (6, 3, 8), (7, 3, 8), (8, 1, 8), (9, 1, 10), (10, 1, 10),
                (11, 2, 10), (12, 3, 10), (13, 1, 10), (14, 2, 10), (15, 1, 12),
                (16, 2, 12), (17, 1, 12), (18, 3, 12), (19, 3, 12), (20, 1, 15),
                (21, 2, 15), (22, 1, 15), (23, 1, 15), (24, 3, 15), (25, 2, 18),
                (26, 1, 18), (27, 2, 18)
        ");

        $this->conn->exec("
            INSERT IGNORE INTO companion_profile (id, journey_started_on, daily_challenge_count)
            VALUES (1, CURDATE(), 3)
        ");

        $this->conn->exec("
            INSERT IGNORE INTO achievements (id, title, description, badge)
            VALUES
                (1, 'First Step', 'Completed your first growth challenge.', '★'),
                (2, 'Three Day Spark', 'Maintained a three-day growth streak.', '◆')
        ");

        $this->conn->exec("
            UPDATE achievements
            SET badge = CASE id WHEN 1 THEN '★' WHEN 2 THEN '◆' ELSE badge END
            WHERE id IN (1, 2)
        ");

        $this->conn->exec("
            INSERT IGNORE INTO user_achievements (achievement_id, unlocked_at)
            VALUES (1, NOW())
        ");

        $this->conn->exec("
            INSERT INTO streaks (user_id, current_streak, longest_streak, last_completed_date)
            SELECT 1, 0, 0, NULL
            WHERE NOT EXISTS (SELECT 1 FROM streaks)
        ");

    }
}
