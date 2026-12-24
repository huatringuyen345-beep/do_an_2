<?php

function news_parse_docx_file(string $path): array
{
    try {
        $archive = new PharData($path);
        if (!isset($archive['word/document.xml'])) {
            throw new InvalidArgumentException('File Word không có nội dung hợp lệ.');
        }
        $documentXml = $archive['word/document.xml']->getContent();
        if (strlen($documentXml) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('Nội dung file Word vượt quá dung lượng cho phép.');
        }
    } catch (InvalidArgumentException $exception) {
        throw $exception;
    } catch (Throwable $exception) {
        throw new InvalidArgumentException('Không đọc được file Word. Hãy lưu lại dưới định dạng .docx rồi tải lên.');
    }

    $document = new DOMDocument();
    if (!$document->loadXML($documentXml, LIBXML_NONET | LIBXML_NOBLANKS)) {
        throw new InvalidArgumentException('Nội dung XML trong file Word không hợp lệ.');
    }
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $paragraphs = [];
    foreach ($xpath->query('//w:body//w:p') as $paragraph) {
        $text = '';
        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $paragraph) as $textNode) {
            if ($textNode->localName === 'tab') {
                $text .= "\t";
            } elseif ($textNode->localName === 'br') {
                $text .= "\n";
            } else {
                $text .= $textNode->textContent;
            }
        }
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            continue;
        }

        $style = $xpath->evaluate('string(./w:pPr/w:pStyle/@w:val)', $paragraph);
        $paragraphs[] = [
            'text' => $text,
            'heading' => preg_match('/^heading[1-6]$/i', $style) === 1,
            'list' => $xpath->evaluate('boolean(./w:pPr/w:numPr)', $paragraph)
                || stripos($style, 'list') !== false,
        ];
    }

    $title = '';
    $summary = '';
    $body = [];
    foreach ($paragraphs as $paragraph) {
        if (preg_match('/^Tiêu đề\s*:\s*(.+)$/iu', $paragraph['text'], $matches) === 1) {
            $title = trim($matches[1]);
            continue;
        }
        if (preg_match('/^Tóm tắt\s*:\s*(.+)$/iu', $paragraph['text'], $matches) === 1) {
            $summary = trim($matches[1]);
            continue;
        }
        $body[] = $paragraph;
    }
    if ($title === '' && $body) {
        $title = array_shift($body)['text'];
    }

    $contentLines = [];
    foreach ($body as $paragraph) {
        $text = $paragraph['text'];
        $isHeading = $paragraph['heading']
            || preg_match('/^(?:Vị trí|Bước)\s+\d+/iu', $text) === 1
            || (mb_strlen($text, 'UTF-8') <= 100
                && preg_match('/[.!?…]$/u', $text) !== 1
                && preg_match('/[:：]$/u', $text) !== 1);
        if ($paragraph['list']) {
            $contentLines[] = '- ' . $text;
        } elseif ($isHeading) {
            $contentLines[] = '## ' . $text;
        } else {
            $contentLines[] = $text;
        }
    }

    $image = null;
    try {
        if (isset($archive['word/_rels/document.xml.rels'])) {
            $relationships = new DOMDocument();
            if ($relationships->loadXML($archive['word/_rels/document.xml.rels']->getContent(), LIBXML_NONET | LIBXML_NOBLANKS)) {
                $relationshipXpath = new DOMXPath($relationships);
                $relationshipXpath->registerNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
                foreach ($relationshipXpath->query('//r:Relationship') as $relationship) {
                    if (substr((string)$relationship->getAttribute('Type'), -6) !== '/image'
                        || $relationship->getAttribute('TargetMode') === 'External') {
                        continue;
                    }
                    $target = str_replace('\\', '/', $relationship->getAttribute('Target'));
                    $archivePath = ltrim($target, '/');
                    if (strpos($target, '/') !== 0) {
                        $archivePath = 'word/' . $target;
                    }
                    $segments = [];
                    foreach (explode('/', $archivePath) as $segment) {
                        if ($segment === '..') {
                            array_pop($segments);
                        } elseif ($segment !== '' && $segment !== '.') {
                            $segments[] = $segment;
                        }
                    }
                    $archivePath = implode('/', $segments);
                    if (strpos($archivePath, 'word/media/') !== 0 || !isset($archive[$archivePath])) {
                        continue;
                    }

                    $contents = $archive[$archivePath]->getContent();
                    if (strlen($contents) <= 5 * 1024 * 1024) {
                        $image = $contents;
                    }
                    break;
                }
            }
        }
    } catch (Throwable $exception) {
        throw new InvalidArgumentException('Không thể đọc ảnh được chèn trong file Word.');
    }

    return [
        'title' => $title,
        'summary' => $summary,
        'content' => implode("\n\n", $contentLines),
        'image' => $image,
    ];
}
