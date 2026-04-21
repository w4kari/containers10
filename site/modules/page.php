<?php

class Page
{
    private string $template;

    public function __construct(string $template)
    {
        $this->template = $template;
    }

    public function Render(array $data): string
    {
        if (!file_exists($this->template)) {
            return "Template not found.";
        }

        $output = file_get_contents($this->template);

        foreach ($data as $key => $value) {
            $output = str_replace(
                "{{" . $key . "}}",
                htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $output
            );
        }

        return $output;
    }
}