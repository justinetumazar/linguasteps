<?php

namespace App\Services;

use App\Content\InvalidContentException;
use App\Content\Item;
use App\Content\Language;
use App\Content\Lesson;
use App\Content\Level;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Normalizer;

/**
 * Reads the course from JSON files: {language}/{level}/{lesson}.json
 */
class CourseRepository
{
    /** @var array<string, Language>|null */
    private ?array $languages = null;

    /** @var array<string, true> */
    private array $usedKeys = [];

    public function __construct(private readonly string $path) {}

    public function language(string $code = 'ko'): Language
    {
        return $this->languages()[$code] ?? abort(404);
    }

    /**
     * The lesson and every lesson before it in the same language, in course order.
     *
     * @return non-empty-list<Lesson>
     */
    public function lessonsUpTo(string $key): array
    {
        foreach ($this->languages() as $language) {
            $lessons = array_merge(...array_column($language->levels, 'lessons'));
            $position = array_search($key, array_column($lessons, 'key'), true);

            if ($position !== false) {
                return array_slice($lessons, 0, $position + 1);
            }
        }

        abort(404);
    }

    public function lesson(string $key): Lesson
    {
        foreach ($this->languages() as $language) {
            foreach ($language->levels as $level) {
                foreach ($level->lessons as $lesson) {
                    if ($lesson->key === $key) {
                        return $lesson;
                    }
                }
            }
        }

        abort(404);
    }

    /**
     * @return array<string, Language>
     */
    private function languages(): array
    {
        return $this->languages ??= $this->readLanguages();
    }

    /**
     * @return array<string, Language>
     */
    private function readLanguages(): array
    {
        $this->usedKeys = [];
        $languages = [];

        foreach (File::isDirectory($this->path) ? File::directories($this->path) : [] as $directory) {
            $data = $this->read("{$directory}/language.json", [
                'code' => ['required', 'string'],
                'name' => ['required', 'string'],
            ]);

            $languages[$data['code']] = new Language($data['code'], $data['name'], $this->readLevels($directory));
        }

        if ($languages === []) {
            throw new InvalidContentException(basename($this->path), 'No languages found.');
        }

        return $languages;
    }

    /**
     * @return list<Level>
     */
    private function readLevels(string $languageDirectory): array
    {
        $levels = [];

        foreach (File::directories($languageDirectory) as $directory) {
            $file = "{$directory}/level.json";
            $data = $this->read($file, [
                'key' => ['required', 'string'],
                'title' => ['required', 'string'],
                'position' => ['required', 'integer'],
            ]);

            $this->claimKey($data['key'], $file);
            $this->ensurePositionIsFree($data['position'], $levels, $file);

            $levels[$data['position']] = new Level(
                $data['key'], $data['title'], $data['position'], $this->readLessons($directory),
            );
        }

        ksort($levels);

        return array_values($levels);
    }

    /**
     * @return list<Lesson>
     */
    private function readLessons(string $levelDirectory): array
    {
        $lessons = [];

        foreach (File::files($levelDirectory) as $entry) {
            if ($entry->getExtension() !== 'json' || $entry->getFilename() === 'level.json') {
                continue;
            }

            $file = $entry->getPathname();
            $data = $this->read($file, [
                'key' => ['required', 'string'],
                'title' => ['required', 'string'],
                'position' => ['required', 'integer'],
                'is_checked' => ['boolean'],
                // A question needs one right answer and three wrong ones.
                'items' => ['required', 'list', 'min:4'],
                'items.*.key' => ['required', 'string'],
                'items.*.text' => ['required', 'string'],
                'items.*.meaning' => ['required', 'string'],
                'items.*.pronunciation' => ['required', 'string'],
                'items.*.spoken_text' => ['nullable', 'string'],
                'items.*.audio_file' => ['nullable', 'string'],
                'items.*.note' => ['nullable', 'string'],
                'items.*.tiles' => ['nullable', 'list', 'min:2'],
                'items.*.tiles.*' => ['required', 'string'],
                'items.*.sound_group' => ['nullable', 'string'],
            ]);

            $this->claimKey($data['key'], $file);
            $this->ensurePositionIsFree($data['position'], $lessons, $file);

            $lessons[$data['position']] = new Lesson(
                $data['key'],
                $data['title'],
                $data['position'],
                (bool) ($data['is_checked'] ?? false),
                array_map(fn (array $item) => $this->makeItem($item, $file), $data['items']),
            );
        }

        ksort($lessons);

        return array_values($lessons);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function makeItem(array $item, string $file): Item
    {
        $this->claimKey($item['key'], $file);

        return new Item(
            key: $item['key'],
            text: $item['text'],
            meaning: $item['meaning'],
            pronunciation: $item['pronunciation'],
            spokenText: $item['spoken_text'] ?? null,
            audioFile: $item['audio_file'] ?? null,
            note: $item['note'] ?? null,
            tiles: $item['tiles'] ?? null,
            soundGroup: $item['sound_group'] ?? null,
        );
    }

    /**
     * @param  array<string, list<string>>  $rules
     * @return array<string, mixed>
     */
    private function read(string $file, array $rules): array
    {
        if (! File::isFile($file)) {
            $this->reject($file, 'The file is missing.');
        }

        $data = json_decode(File::get($file), true);

        if (! is_array($data)) {
            $this->reject($file, 'The file is not valid JSON.');
        }

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            $this->reject($file, $validator->errors()->first());
        }

        // The same Hangul can be stored in two ways. Mixing them would make equal answers differ.
        if (! Normalizer::isNormalized(json_encode($data, JSON_UNESCAPED_UNICODE), Normalizer::FORM_C)) {
            $this->reject($file, 'Korean text must be stored in Unicode NFC form.');
        }

        return $data;
    }

    /**
     * Saved progress refers to keys, so a key may only ever mean one thing.
     */
    private function claimKey(string $key, string $file): void
    {
        if (isset($this->usedKeys[$key])) {
            $this->reject($file, "The key [{$key}] is already used.");
        }

        $this->usedKeys[$key] = true;
    }

    /**
     * @param  array<int, Level|Lesson>  $taken
     */
    private function ensurePositionIsFree(int $position, array $taken, string $file): void
    {
        if (isset($taken[$position])) {
            $this->reject($file, "The position {$position} is already used by [{$taken[$position]->key}].");
        }
    }

    private function reject(string $file, string $problem): never
    {
        $name = str_replace('\\', '/', substr($file, strlen($this->path) + 1));

        throw new InvalidContentException($name, $problem);
    }
}
