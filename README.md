# LinguaSteps

A web app for learning Korean from zero, one small step at a time. It starts with Hangul, the
Korean alphabet. No account is needed: progress stays in your browser.

## What it does

- **10 Hangul lessons**, from the first vowels to reading real words
- **Quizzes** with multiple choice, listening, and building words from letters. A score of 80%
  opens the next lesson.
- **Daily review** that brings each item back after 1, 3, 7, 14, 30, then 60 days
- **Korean audio** from the browser's own voice. Without a Korean voice, listening is left out.

Lessons that a Korean speaker or a trusted textbook has not confirmed are marked "Not yet checked".

## Built with

Laravel 13, PHP 8.5, Vue 3 (Composition API), Tailwind CSS 4 and Vite.

## How it works

- Lessons are JSON files in `content/`. They are checked when they are read, so a mistake is
  reported with the file name.
- Laravel builds each page and quiz. Vue shows them and handles the answers.
- Progress is kept in the browser's `localStorage`, so the server stores no learner data and
  needs no database.

## Run it on your computer

You need PHP 8.5, Composer and Node.js 24. These commands are for Windows Command Prompt:

```bat
composer install
npm install
copy .env.example .env
php artisan key:generate
npm run build
php artisan serve --port=8090
```

Then open `http://127.0.0.1:8090`.

## Run the tests

```bat
php artisan test
npm test
```

## Add a lesson

1. Copy a lesson file in `content/ko/01-hangul/`.
2. Give the lesson and each item a new `key`, and the lesson the next free `position`.
3. Write at least 4 items, each with `text`, `meaning` and `pronunciation`.
4. Keep `is_checked` as `false` until someone reliable has confirmed the content.
5. Update the lesson list in `tests/Feature/HangulContentTest.php`, then run the tests.
