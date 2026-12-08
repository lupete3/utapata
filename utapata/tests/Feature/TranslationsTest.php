<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Chaque texte de l'interface (clé en français) doit exister en swahili et en anglais.
 */
class TranslationsTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function translationKeys(): array
    {
        $keys = [];

        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path('Http'))] as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
            array_push($keys, ...$matches[1]);
        }

        foreach (ReportReason::cases() as $reason) {
            $keys[] = $reason->label();
        }

        return array_values(array_unique(array_map('stripslashes', $keys)));
    }

    public function test_every_interface_text_is_translated(): void
    {
        $keys = $this->translationKeys();
        $this->assertNotEmpty($keys);

        foreach (['sw', 'en'] as $locale) {
            $translations = json_decode(File::get(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
            $missing = array_values(array_diff($keys, array_keys($translations)));

            $this->assertSame([], $missing, "Textes sans traduction dans lang/{$locale}.json");
        }
    }
}
