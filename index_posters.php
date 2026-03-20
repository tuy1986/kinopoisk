<?php
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

function loadItems(string $filePath, string $kind): array
{
    if (!file_exists($filePath)) {
        return [];
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($filePath);
    if ($xml === false) {
        return [];
    }

    $items = [];
    foreach ($xml->movie as $item) {
        $countries = [];
        if (isset($item->country->name)) {
            foreach ($item->country->name as $country) {
                $countries[] = trim((string) $country);
            }
        }

        $genres = [];
        if (isset($item->genre->name)) {
            foreach ($item->genre->name as $genre) {
                $genres[] = trim((string) $genre);
            }
        }

        $poster = '';
        if (isset($item->poster->small['url'])) {
            $poster = (string) $item->poster->small['url'];
        } elseif (isset($item->poster->medium['url'])) {
            $poster = (string) $item->poster->medium['url'];
        } elseif (isset($item->poster->big['url'])) {
            $poster = (string) $item->poster->big['url'];
        }

        $titleRu = trim((string) $item->title_russian);
        $titleOriginal = trim((string) $item->title_original);

        $items[] = [
            'id' => (string) $item->id,
            'kind' => $kind,
            'title_ru' => $titleRu !== '' ? $titleRu : 'Без названия',
            'title_original' => $titleOriginal,
            'year' => (int) $item->year,
            'runtime' => (int) $item->runtime,
            'imdb' => isset($item->imdb['rating']) ? (float) $item->imdb['rating'] : 0,
            'kinopoisk' => isset($item->kinopoisk['rating']) ? (float) $item->kinopoisk['rating'] : 0,
            'countries' => implode(', ', $countries),
            'genres' => implode(', ', $genres),
            'url' => (string) $item->url,
            'poster' => $poster,
        ];
    }

    return $items;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$movies = loadItems(__DIR__ . '/movies.xml', 'Фильм');
$serials = loadItems(__DIR__ . '/serials.xml', 'Сериал');
$all = array_merge($movies, $serials);

$typeFilter = $_GET['type'] ?? 'all';
$genreFilter = trim($_GET['genre'] ?? '');
$yearFilter = trim($_GET['year'] ?? '');

$filtered = array_filter($all, function (array $item) use ($typeFilter, $genreFilter, $yearFilter): bool {
    if ($typeFilter !== 'all') {
        $expected = $typeFilter === 'movie' ? 'Фильм' : 'Сериал';
        if ($item['kind'] !== $expected) {
            return false;
        }
    }

    if ($genreFilter !== '' && mb_stripos($item['genres'], $genreFilter) === false) {
        return false;
    }

    if ($yearFilter !== '' && (string) $item['year'] !== $yearFilter) {
        return false;
    }

    return true;
});

usort($filtered, fn(array $a, array $b): int => $b['imdb'] <=> $a['imdb']);

$top = $all;
usort($top, fn(array $a, array $b): int => $b['imdb'] <=> $a['imdb']);
$top = array_slice($top, 0, 5);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Практическая работа по PHP и XML</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f5f5f5; color: #222; }
        h1, h2 { color: #222; }
        .card { background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: #fff; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 14px; vertical-align: top; }
        th { background: #efefef; }
        input, select, button { padding: 8px; margin-right: 10px; margin-bottom: 10px; }
        a { color: #0b57d0; text-decoration: none; }
        .poster { width: 70px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.15); }
        .muted { color: #666; font-size: 13px; }
        .title-cell strong { display: block; margin-bottom: 4px; }
    </style>
</head>
<body>
    <h1>Практическая работа: обработка XML в PHP</h1>

    <div class="card">
        <h2>Описание</h2>
        <p>Скрипт читает два XML-файла, объединяет фильмы и сериалы, показывает постеры и позволяет фильтровать записи по типу, жанру и году.</p>
        <p><strong>Фильмов:</strong> <?= count($movies) ?> |
           <strong>Сериалов:</strong> <?= count($serials) ?> |
           <strong>Всего записей:</strong> <?= count($all) ?></p>
    </div>

    <div class="card">
        <h2>Фильтр</h2>
        <form method="get">
            <select name="type">
                <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Все записи</option>
                <option value="movie" <?= $typeFilter === 'movie' ? 'selected' : '' ?>>Только фильмы</option>
                <option value="serial" <?= $typeFilter === 'serial' ? 'selected' : '' ?>>Только сериалы</option>
            </select>

            <input type="text" name="genre" placeholder="Жанр" value="<?= e($genreFilter) ?>">
            <input type="text" name="year" placeholder="Год" value="<?= e($yearFilter) ?>">

            <button type="submit">Показать</button>
            <a href="index_posters.php">Сбросить</a>
        </form>
    </div>

    <div class="card">
        <h2>Топ-5 по рейтингу IMDb</h2>
        <ol>
            <?php foreach ($top as $item): ?>
                <li>
                    <?= e($item['title_ru']) ?> (<?= $item['year'] ?>) —
                    IMDb: <strong><?= $item['imdb'] ?></strong>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="card">
        <h2>Список фильмов и сериалов</h2>
        <p>Найдено записей: <strong><?= count($filtered) ?></strong></p>

        <table>
            <tr>
                <th>Постер</th>
                <th>Название</th>
                <th>Тип</th>
                <th>Год</th>
                <th>Жанры</th>
                <th>Страны</th>
                <th>IMDb</th>
                <th>Кинопоиск</th>
                <th>Ссылка</th>
            </tr>

            <?php foreach ($filtered as $item): ?>
                <tr>
                    <td>
                        <?php if ($item['poster'] !== ''): ?>
                            <img class="poster" src="<?= e($item['poster']) ?>" alt="<?= e($item['title_ru']) ?>">
                        <?php else: ?>
                            <span class="muted">Нет постера</span>
                        <?php endif; ?>
                    </td>
                    <td class="title-cell">
                        <strong><?= e($item['title_ru']) ?></strong>
                        <?php if ($item['title_original'] !== ''): ?>
                            <span class="muted"><?= e($item['title_original']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($item['kind']) ?></td>
                    <td><?= $item['year'] ?></td>
                    <td><?= e($item['genres']) ?></td>
                    <td><?= e($item['countries']) ?></td>
                    <td><?= $item['imdb'] ?></td>
                    <td><?= $item['kinopoisk'] ?></td>
                    <td><a href="<?= e($item['url']) ?>" target="_blank">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>
