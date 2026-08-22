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

function extractDocumentText(string $filePath, string $extension): string {
    if ($extension === 'pdf') { return extractPdfText($filePath); }
    if ($extension === 'doc') {
        if (!function_exists('shell_exec')) { throw new RuntimeException('DOC extraction requires Antiword, but shell execution is disabled on this server.'); }
        $command = escapeshellcmd(ANTIWORD_PATH) . ' ' . escapeshellarg($filePath) . ' 2>NUL';
        $text = shell_exec($command);
        $text = is_string($text) ? preg_replace('/\s+/u', ' ', trim($text)) : '';
        if (!is_string($text) || mb_strlen($text) < 20) { throw new RuntimeException('Unable to read this DOC file. Install Antiword and set ANTIWORD_PATH in .env.'); }
        return $text;
    }
    if ($extension !== 'docx' || !class_exists('ZipArchive')) { throw new RuntimeException('This document type is not supported by this server.'); }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) { throw new RuntimeException('Unable to read this Word document.'); }
    $xml = $zip->getFromName('word/document.xml'); $zip->close();
    if (!is_string($xml)) { throw new RuntimeException('Unable to read this Word document.'); }
    $text = preg_replace('/\s+/u', ' ', trim(strip_tags(str_replace('</w:p>', "\n", $xml)))) ?? '';
    if (mb_strlen($text) < 20) { throw new RuntimeException('This Word document does not contain readable text.'); }
    return $text;
}
