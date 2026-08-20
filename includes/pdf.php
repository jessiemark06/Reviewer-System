<?php
declare(strict_types=1);

function extractPdfText(string $filePath): string {
    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) { throw new RuntimeException('PDF parser dependency is not installed.'); }
    require_once $autoload;
    try { $text = (new \Smalot\PdfParser\Parser())->parseFile($filePath)->getText(); }
    catch (Throwable $e) { throw new RuntimeException('Unable to read this PDF.'); }
    $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
    if (mb_strlen($text) < 20) { throw new RuntimeException('This PDF does not contain readable text. It may be a scanned/image-only PDF. Please upload a text-based PDF.'); }
    return $text;
}
