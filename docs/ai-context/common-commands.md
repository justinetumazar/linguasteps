# Common commands

Use PHP 8.5. If `php -v` shows an older version, use the full path to PHP 8.5 instead of `php`.

| Task | Command |
|---|---|
| Start the app | `php artisan serve --port=8090` |
| Build the CSS and JavaScript | `npm run build` |
| Rebuild them while editing | `npm run dev` |
| Run the PHP tests | `php artisan test --compact` |
| Run the JavaScript tests | `npm test` |
| Check the PHP code style | `php vendor/bin/pint --test` |
| Fix the PHP code style | `php vendor/bin/pint` |
| Make a key for Render | `php artisan key:generate --show` |

The key from the last command is a secret. Enter it only in Render's dashboard.
