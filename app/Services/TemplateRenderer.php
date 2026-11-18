<?php

namespace App\Services;

use App\Models\NotificationTemplate;
use Illuminate\Support\Arr;

class TemplateRenderer
{
    public function render(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_.]+)\s*\}\}/', function (array $m) use ($vars) {
            $value = Arr::get($vars, $m[1]);

            return is_scalar($value) ? (string) $value : '';
        }, $template);
    }

    /** @return array{subject:string, body:string}|null */
    public function build(string $key, string $channel, string $locale, array $vars): ?array
    {
        $template = NotificationTemplate::query()
            ->where('key', $key)
            ->where('channel', $channel)
            ->where('is_active', true)
            ->whereIn('locale', array_unique([$locale, 'en']))
            ->orderByRaw("case when locale = ? then 0 else 1 end", [$locale])
            ->first();

        if (! $template) {
            return null;
        }

        return [
            'subject' => trim($this->render((string) $template->subject, $vars)),
            'body' => trim($this->render($template->body, $vars)),
        ];
    }
}
