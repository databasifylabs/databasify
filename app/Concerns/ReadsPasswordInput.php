<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Support\Str;

use function Laravel\Prompts\password;

use Symfony\Component\Console\Input\StreamableInputInterface;

trait ReadsPasswordInput
{
    private function passwordFromInput(string $label): string
    {
        $stream = $this->input instanceof StreamableInputInterface ? $this->input->getStream() : null;
        $stream ??= STDIN;

        if (stream_isatty($stream)) {
            return password($label, required: true);
        }

        return Str::of(stream_get_contents($stream) ?: '')->rtrim("\r\n")->value();
    }
}
