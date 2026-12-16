<?php
// Format the saved text without interpreting it as HTML or changing its wording.
$profileParagraphs = preg_split('/\R\s*\R/u', trim($value), -1, PREG_SPLIT_NO_EMPTY);
foreach ($profileParagraphs as $profileParagraph):
    $profileLines = preg_split('/\R/u', trim($profileParagraph), -1, PREG_SPLIT_NO_EMPTY);
    $bullets = count($profileLines) > 1 && array_filter($profileLines, static fn ($line) => preg_match('/^\s*[-*•]\s+/u', $line) !== 1) === [];
    $numbered = count($profileLines) > 1 && array_filter($profileLines, static fn ($line) => preg_match('/^\s*\d+[.)]\s+/u', $line) !== 1) === [];
    $listStart = 1;
    if ($numbered) {
        $numbers = array_map(static function ($line): int { preg_match('/^\s*(\d+)/', $line, $matches); return (int) $matches[1]; }, $profileLines);
        $listStart = $numbers[0];
        $numbered = $numbers === range($listStart, $listStart + count($numbers) - 1);
    }
?>
    <?php if ($bullets || $numbered): ?>
        <?php $tag = $numbered ? 'ol' : 'ul'; ?><<?= $tag ?><?= $numbered && $listStart !== 1 ? ' start="' . $listStart . '"' : '' ?>>
            <?php foreach ($profileLines as $line): ?><li><?= esc(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/u', '', $line)) ?></li><?php endforeach ?>
        </<?= $tag ?>>
    <?php else: ?><p class="preserve-lines"><?= esc($profileParagraph) ?></p><?php endif ?>
<?php endforeach ?>
