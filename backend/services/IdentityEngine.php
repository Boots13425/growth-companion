<?php

class IdentityEngine
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? (new Database())->connect();
    }

    public function awardPoints($templateId)
    {
        // Get trait mappings
        $stmt = $this->db->prepare("
            SELECT * FROM challenge_trait_rewards
            WHERE template_id = ?
        ");

        $stmt->execute([$templateId]);
        $rewards = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rewards as $reward) {

            $stmt = $this->db->prepare("
                UPDATE trait_progress
                SET points = points + ?
                WHERE trait_id = ?
            ");

            $stmt->execute([
                $reward["points_awarded"],
                $reward["trait_id"]
            ]);
        }
    }
}
