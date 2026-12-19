<?php

function jm_preview_edit(bool $enabled, string $resource, array $row, string $field): string
{
    if (! $enabled) {
        return '';
    }
    $target = \Config\PreviewGuide::target($resource, $row, $field);
    return $target === [] ? '' : ' data-preview-edit="' . esc(json_encode($target, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'attr') . '"';
}

/** Judul bagian halaman publik yang bisa diubah dari admin (Kelola Homepage → Judul Bagian). */
function jm_section_title(string $key): string
{
    static $cache = [];
    $request = spl_object_id(service('request'));
    if (! isset($cache[$request])) {
        $row = null;
        try {
            $row = db_connect()->table('homepage_contents')->select('body')->where('section_key', \Config\SectionTitles::SECTION)
                ->where('item_key', 'main')->get()->getRowArray();
        } catch (\Throwable) { /* Defaults keep public pages working before the first save. */ }
        $cache = [$request => \Config\SectionTitles::resolve($row['body'] ?? null)];
    }

    return $cache[$request][$key] ?? '';
}

/** Lets the admin preview point to the title field and update the text while typing. */
function jm_section_title_attrs(bool $preview, string $key): string
{
    return $preview ? ' data-section-title="' . esc($key, 'attr') . '"' . jm_preview_edit(true, 'judul-bagian', [], $key) : '';
}

function jm_media_key_is_valid(string $key): bool
{
    return preg_match('/\A[a-z0-9][a-z0-9_-]{0,119}\.(?:jpe?g|png|webp)\z/i', $key) === 1;
}

function jm_media_url(string $kind, ?string $key): ?string
{
    if ($key === null || ! jm_media_key_is_valid($key) || ! is_file(WRITEPATH . 'uploads/media/' . $key)) {
        return null;
    }

    return url_to('public.media', $kind, $key);
}

/** Plain text for search results and link previews, cut at a word boundary. */
function jm_meta_text(?string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text ?? '')) ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    $cut = mb_substr($text, 0, $limit - 1);
    $space = mb_strrpos($cut, ' ');

    return rtrim($space === false ? $cut : mb_substr($cut, 0, $space), ' ,.;:') . '…';
}

/**
 * Title words with whether each gets the red marker. "*" marks every word; without a match the last word is marked.
 *
 * @return list<array{0: string, 1: bool}>
 */
function jm_title_words(string $title, string|array $marked): array
{
    $words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY);
    // Ignore capitals and punctuation around a word, so "Mart," still matches "mart".
    $plain = static fn (string $word): string => mb_strtolower(preg_replace('/\A[^\p{L}\p{N}]+(?=.*[\p{L}\p{N}])|(?<=[\p{L}\p{N}])[^\p{L}\p{N}]+\z/u', '', $word));
    $marked = array_map($plain, array_filter((array) $marked, static fn (mixed $word): bool => is_string($word) && $word !== ''));
    $result = array_map(static fn (string $word): array => [$word, in_array('*', $marked, true) || in_array($plain($word), $marked, true)], $words);
    if ($result !== [] && ! in_array(true, array_column($result, 1), true)) {
        $result[array_key_last($result)][1] = true;
    }

    return $result;
}

/** Escaped title with the chosen words in the red marker; neighbouring words share one marker. */
function jm_marked_title(string $title, string|array $marked = ''): string
{
    $html = '';
    $open = false;
    foreach (jm_title_words($title, $marked) as $index => [$word, $isMarked]) {
        $html .= ($open && ! $isMarked ? '</span>' : '') . ($index > 0 ? ' ' : '') . ($isMarked && ! $open ? '<span class="title-marker">' : '') . esc($word);
        $open = $isMarked;
    }

    return $html . ($open ? '</span>' : '');
}

/** Heading with the chosen title animation. The markup stays readable without CSS or scripts. */
function jm_animated_title(string $tag, string $title, string $effect, string|array $marked = '', string $id = '', string $class = ''): string
{
    $title = trim($title);
    $label = $style = '';
    if ($effect === 'words' || $effect === 'typewriter') {
        $tokens = $effect === 'words' ? preg_split('/(\s+)/u', $title, -1, PREG_SPLIT_DELIM_CAPTURE) : mb_str_split($title);
        $count = count(array_filter($tokens, static fn (string $token): bool => trim($token) !== ''));
        // Long titles speed up, so the whole title is readable within about two seconds.
        $step = min($effect === 'words' ? 90 : 50, (int) (1800 / max(1, $count)));
        $content = '';
        $index = 0;
        foreach ($tokens as $token) {
            $content .= trim($token) === '' ? esc($token)
                : '<span class="title-' . ($effect === 'words' ? 'word' : 'letter') . '" style="--title-delay:' . $step * $index++ . 'ms">' . esc($token) . '</span>';
        }
        $style = ' style="--title-step:' . $step . 'ms"';
        // Screen readers get the whole title instead of separate letters.
        $label = $effect === 'typewriter' ? ' aria-label="' . esc($title, 'attr') . '"' : '';
    } else {
        $content = in_array($effect, ['marker', 'fade-marker'], true) ? jm_marked_title($title, $marked) : esc($title);
    }

    return '<' . $tag . ($id === '' ? '' : ' id="' . $id . '"') . ' class="' . trim($class . ' title-reveal') . '" data-title-animation="' . esc($effect) . '"' . $style . $label . '>' . $content . '</' . $tag . '>';
}

function jm_cta_url(?string $url): ?string
{
    if ($url === null || preg_match('~\A/(?!/)[a-z0-9/_-]*(?:\#[a-z0-9_-]+)?\z~i', $url) !== 1) {
        return null;
    }

    return site_url(ltrim($url, '/'));
}

function jm_promo_period(array $promo, ?DateTimeZone $zone = null): string
{
    $utc = new DateTimeZone('UTC');
    $local = $zone ?? jm_timezone();
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $format = static function (string $timestamp) use ($utc, $local, $months): string {
        $day = (new DateTimeImmutable($timestamp, $utc))->setTimezone($local);

        return $day->format('j') . ' ' . $months[(int) $day->format('n') - 1] . ' ' . $day->format('Y');
    };
    $start = $format($promo['starts_at']);
    $end = $format($promo['ends_at']);

    return $start === $end ? $start : $start . ' – ' . $end;
}

/**
 * Days left until a promo ends, counted in the website's local calendar days.
 *
 * @return array{label: string, urgent: bool}
 */
function jm_promo_remaining(string $endsAt, ?DateTimeImmutable $now = null): array
{
    $local = jm_timezone();
    $today = ($now ?? new DateTimeImmutable())->setTimezone($local)->setTime(0, 0);
    $lastDay = (new DateTimeImmutable($endsAt, new DateTimeZone('UTC')))->setTimezone($local)->setTime(0, 0);
    $days = max(0, (int) $today->diff($lastDay)->format('%r%a'));

    return [
        'label' => match ($days) { 0 => 'Berakhir hari ini', 1 => 'Berakhir besok', default => 'Berakhir ' . $days . ' hari lagi' },
        'urgent' => $days <= 3,
    ];
}

function jm_rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

/** Rounded down to whole hundreds, so the saving is never smaller than the discount. */
function jm_discounted_price(int $normal, int $percent): int
{
    $price = intdiv($normal * (100 - $percent), 100);

    return $price >= 1000 ? intdiv($price, 100) * 100 : $price;
}

/** Rounded down, so the website never promises more than the real saving. */
function jm_saving_percent(int $normal, int $promo): int
{
    return $normal > 0 && $promo < $normal ? intdiv(($normal - $promo) * 100, $normal) : 0;
}

function jm_promo_card_background(array $promo): array
{
    $result = ['mode' => 'auto', 'color' => null, 'image' => null, 'ink' => '#ffffff'];
    if (($promo['card_background_mode'] ?? '') === 'photo') {
        $image = jm_media_url('promo-card', $promo['card_background_key'] ?? null);
        if ($image !== null) {
            $result['mode'] = 'photo';
            $result['image'] = $image;
        }
    } elseif (($promo['card_background_mode'] ?? '') === 'color') {
        $color = $promo['card_background_color'] ?? '';
        if (preg_match('/\A#[0-9a-fA-F]{6}\z/', $color)) {
            $channels = array_map(static function ($hex): float {
                $value = hexdec($hex) / 255;
                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(substr($color, 1), 2));
            $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
            $result = ['mode' => 'color', 'color' => strtolower($color), 'image' => null,
                'ink' => $luminance > 0.179 ? '#000000' : '#ffffff'];
        }
    }
    return $result;
}

function jm_contact_email(?string $email): ?string
{
    return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
}

function jm_carousel_background(array $slide): array
{
    $result = jm_about_background([
        'hero_background_mode' => ($slide['background_mode'] ?? '') === 'gradient' ? 'gradient' : 'auto',
        'hero_gradient_start' => $slide['gradient_start'] ?? null, 'hero_gradient_end' => $slide['gradient_end'] ?? null,
        'hero_gradient_angle' => $slide['gradient_angle'] ?? 125,
    ]);
    if (($slide['background_mode'] ?? '') === 'photo') {
        $image = jm_media_url('promo-slide-bg', $slide['background_key'] ?? null);
        if ($image !== null || ! empty($slide['draft_background_key'])) {
            $result = array_replace($result, ['mode' => 'photo', 'image' => $image, 'overlay' => true]);
        }
    }
    return $result;
}

function jm_about_background(array $profile): array
{
    $default = ['mode' => 'auto', 'gradient' => 'linear-gradient(125deg, #c91632 0%, #8a1028 48%, #151014 100%)', 'ink' => '#ffffff', 'overlay' => false, 'image' => null];
    if (($profile['hero_background_mode'] ?? '') === 'photo') {
        $image = jm_media_url('about-hero', $profile['hero_background_key'] ?? null);
        if ($image !== null || ! empty($profile['draft_hero_image'])) {
            return array_replace($default, ['mode' => 'photo', 'overlay' => true, 'image' => $image]);
        }
    }
    if (($profile['hero_background_mode'] ?? '') !== 'gradient') {
        return $default;
    }
    $start = $profile['hero_gradient_start'] ?? '';
    $end = $profile['hero_gradient_end'] ?? '';
    $angle = filter_var($profile['hero_gradient_angle'] ?? 125, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 360]]);
    if (! is_string($start) || ! is_string($end) || ! preg_match('/\A#[0-9a-fA-F]{6}\z/', $start) || ! preg_match('/\A#[0-9a-fA-F]{6}\z/', $end) || $angle === false) {
        return $default;
    }
    $a = array_map('hexdec', str_split(substr($start, 1), 2));
    $b = array_map('hexdec', str_split(substr($end, 1), 2));
    $darkContrast = $lightContrast = INF;
    // Check the gradient between its endpoints, including colors behind the text.
    for ($sample = 0; $sample <= 16; $sample++) {
        $channels = [];
        for ($channel = 0; $channel < 3; $channel++) {
            $value = ($a[$channel] + ($b[$channel] - $a[$channel]) * $sample / 16) / 255;
            $channels[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }
        $luminance = .2126 * $channels[0] + .7152 * $channels[1] + .0722 * $channels[2];
        $darkContrast = min($darkContrast, ($luminance + .05) / .05);
        $lightContrast = min($lightContrast, 1.05 / ($luminance + .05));
    }
    return array_replace($default, [
        'mode' => 'gradient', 'gradient' => 'linear-gradient(' . $angle . 'deg, ' . strtolower($start) . ', ' . strtolower($end) . ')',
        'ink' => $darkContrast >= 4.5 ? '#000000' : '#ffffff',
        'overlay' => $darkContrast < 4.5 && $lightContrast < 4.5,
    ]);
}

function jm_products_section_background(array $settings): array
{
    $mode = $settings['background_mode'] ?? 'auto';
    if ($mode === 'color') {
        // Reuse the same safe color and contrast calculation as the promo card.
        return jm_promo_card_background(['card_background_mode' => 'color', 'card_background_color' => $settings['background_color'] ?? '']);
    }
    $result = ['mode' => 'auto', 'color' => null, 'image' => null, 'ink' => '#ffffff'];
    if ($mode === 'photo') {
        $image = jm_media_url('produk-latar', $settings['image_key'] ?? null);
        if ($image !== null || ! empty($settings['draft_image'])) {
            $result['mode'] = 'photo';
            $result['image'] = $image;
        }
    }
    return $result;
}

function jm_mailto_url(string $email): string
{
    return 'mailto:' . str_replace('%40', '@', rawurlencode($email));
}

function jm_contact_phone(?string $phone): ?string
{
    $number = preg_replace('/[^0-9+]/', '', $phone ?? '');

    return preg_match('/\A\+?[0-9]{6,20}\z/', $number) === 1 ? $number : null;
}

/** Chat link for numbers with an area or country code. Short service numbers have no WhatsApp. */
function jm_whatsapp_url(?string $phone): ?string
{
    $number = jm_contact_phone($phone);
    if ($number === null || preg_match('/\A(?:\+|0(?!0)|62)/', $number) !== 1) {
        return null;
    }
    $number = $number[0] === '0' ? '62' . substr($number, 1) : ltrim($number, '+');
    // Also accept the common +62 (0)8xx notation.
    $number = preg_replace('/\A620/', '62', $number);

    return preg_match('/\A[1-9][0-9]{8,14}\z/', $number) === 1 ? 'https://wa.me/' . $number : null;
}

function jm_branch_map(array $branch): array
{
    $latitude = $branch['latitude'] ?? null;
    $longitude = $branch['longitude'] ?? null;
    $location = trim($branch['address'] ?? '');
    $embed = null;
    if (is_numeric($latitude) && is_numeric($longitude) && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180) {
        $location = $latitude . ',' . $longitude;
    }
    if ($location !== '') {
        $embed = 'https://www.google.com/maps?' . http_build_query(['q' => $location, 'z' => 16, 't' => 'm', 'hl' => 'id', 'output' => 'embed']);
    }
    return [
        'embed' => $embed,
        'directions' => $location === '' ? null : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location),
    ];
}
