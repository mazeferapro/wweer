<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Symfony\Contracts\Translation\TranslatorInterface;

class Translator implements TranslatorContract, TranslatorInterface
{
    protected $langPaths = [];
    protected $baseTranslations = [];
    protected $translations = [];
    protected $locale = 'en';

    public function addNamespace(string $namespace, string $path): void
    {
        $this->langPaths[$namespace] = $path . \DIRECTORY_SEPARATOR;
    }

    public function all(bool $reload = false): array
    {
        if (!$reload && !empty($this->baseTranslations))
            return $this->baseTranslations;

        $translations = [];

        foreach ($this->langPaths as $langDirPath) {
            foreach (glob($langDirPath . '*.php') as $langFilePath) {
                $locale = str_replace('.php', '', str_replace($langDirPath, '', $langFilePath));

                if (!array_key_exists($locale, $translations))
                    $translations[$locale] = [];

                $translations[$locale] = array_merge($translations[$locale], include $langFilePath);
            }
        }

        $this->baseTranslations = $translations;
        $this->translations = [];
        return $translations;
    }

    public function allWithoutCategories(): array
    {
        $translations = [];

        foreach ($this->all() as $locale => $localeTranslations) {
            if (!array_key_exists($locale, $translations))
                $translations[$locale] = [];

            foreach ($localeTranslations as $category => $values) {
                $translations[$locale] = array_merge($translations[$locale], $values);
            }
        }

        return $translations;
    }

    public function allWithOverrides(): array
    {
        if (!empty($this->translations))
            return $this->translations;

        $translations = $this->allWithoutCategories();
        $translationOverrides = Translation::where('locale', $this->getLocale())->get()->pluck('value', 'key')->toArray();

        if (array_key_exists($this->getLocale(), $translations)) {
            $translations[$this->getLocale()] = array_merge($translations[$this->getLocale()], $translationOverrides);
        } else {
            $translations[$this->getLocale()] = $translationOverrides;
        }

        $this->translations = $translations;
        return $translations;
    }


    public function getHash(): string
    {
        return crc32(Translation::where('locale', $this->getLocale())->orderBy('updated_at', 'DESC')->first()->updated_at ?? $this->getLocale());
    }

    public function get($key, array $replace = [], $locale = null): string
    {
        if ($locale === null)
            $locale = $this->getLocale();

        $translations = $this->allWithOverrides();

        if (!empty($translations[$locale][$key])) {
            $value = $translations[$locale][$key];
        } else if (!empty($translations['en'][$key])) {
            $value = $translations['en'][$key];
        } else {
            $value = str_replace('_', ' ', ucfirst((string) $key));
        }

        foreach ($replace as $replacement)
            $value = preg_replace('/%s/', (string) $replacement, $value, 1);

        return $value;
    }

    public function choice($key, $number, array $replace = [], $locale = null): string
    {
        return $this->get($key, $replace, $locale);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale($locale): void
    {
        $this->locale = $locale;
    }

    public function trans(string $id, array $parameters = [], string $domain = null, string $locale = null)
    {
        return $this->get($id, $parameters, $locale);
    }
}
