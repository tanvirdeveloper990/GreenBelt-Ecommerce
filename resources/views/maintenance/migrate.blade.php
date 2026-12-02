<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database update</title>
</head>
<body>
    <main>
        <h1>Database update</h1>
        @if(session('migration_success'))
            <p role="status">{{ session('migration_success') }}</p>
        @endif
        @if(session('migration_error'))
            <p role="alert">{{ session('migration_error') }}</p>
        @endif
        <form method="post" action="{{ route('admin.migrate.run') }}">
            @csrf
            <button type="submit">Run database migrations</button>
        </form>
    </main>
</body>
</html>
