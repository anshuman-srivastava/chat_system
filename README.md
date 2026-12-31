# Local chat demo

A PHP/MySQL learning demo for exchanging messages between local browser sessions. Choose a display name, send messages, and see the latest 100 messages update through polling.

**Local development only.** Names are self-selected and can be impersonated; there are no authenticated accounts, access controls, or moderation. Do not expose this demo to the internet or use it for sensitive conversations.

## Setup

Install PHP 8.2 or newer with `pdo_mysql` and a MySQL server. Create a dedicated database and a restricted database user, then apply `schema.sql`. Grant the application user SELECT and INSERT on `chat_messages`.

The new table is separate from the old `messages` table. Existing messages are not migrated automatically.

For example, after creating the `chat_demo` database and an administrative or migration user, apply the schema from the repository root:

```powershell
mysql -u <migration_user> -p chat_demo --execute="source schema.sql"
```

Replace `<migration_user>` with the actual MySQL username. Then set the environment variables in the shell that will run PHP, using the restricted application user:

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_NAME = 'chat_demo'
$env:DB_USER = 'chat_app'
$env:DB_PASSWORD = '<your database password>'
php -S 127.0.0.1:8000
```

Open `http://127.0.0.1:8000` in two different browser profiles or private windows to try separate sessions. `DB_PORT` defaults to 3306. Configure secrets through environment variables, not source files.

Messages are stored in MySQL. The PHP built-in server is intended for local development; stop it with Ctrl+C.

## Integration test

The test inserts a message, so run it only against a disposable test database and running test instance. It requires Node.js 18 or newer.

```powershell
$env:CHAT_TEST_URL = 'http://127.0.0.1:8000'
node --test .\tests\chat.test.mjs
```

## License

The project is available under the [MIT License](LICENSE).
