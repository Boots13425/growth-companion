<?php

class MotivationEngine
{
    public function getCompletionMessage()
    {
        $messages = [
            "You kept a promise to yourself today.",
            "Small actions create powerful change.",
            "Future you will thank you for this.",
            "Consistency is becoming your superpower.",
            "You showed up for yourself today."
        ];

        return $messages[array_rand($messages)];
    }

    public function getRandomMessage($context)
    {
        return $this->getCompletionMessage();
    }
}