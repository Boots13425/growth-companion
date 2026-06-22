<?php

class ChallengeFormatter
{
    public static function description(array $challenge): string
    {
        $target = (int)$challenge["target_value"];
        $unit = self::unitForTarget((string)$challenge["target_unit"], $target);

        return str_replace(
            ["{target}", "{unit}"],
            [(string)$target, $unit],
            (string)$challenge["description"]
        );
    }

    private static function unitForTarget(string $unit, int $target): string
    {
        if ($target !== 1) {
            return $unit;
        }

        $singularUnits = [
            "minutes" => "minute",
            "priorities" => "priority",
            "glasses" => "glass",
            "things" => "thing",
            "ideas" => "idea",
            "days" => "day",
            "thoughts" => "thought"
        ];

        return $singularUnits[$unit] ?? $unit;
    }
}
