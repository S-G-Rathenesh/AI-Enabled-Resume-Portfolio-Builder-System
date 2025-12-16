<?php
// resume/utils/docx_mapper.php
// DOM-aware DOCX placeholder replacement utilities.

function replace_docx_placeholders(string $templatePath, array $placeholders, string $targetPath): bool
{
    if (!is_file($templatePath)) return false;
    if (!class_exists('ZipArchive')) return false;

    $zip = new ZipArchive();
    if ($zip->open($templatePath) !== true) return false;
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if ($xml === false) return false;

    $modified = _docx_replace_document_xml($xml, $placeholders);
    if ($modified === false) return false;

    // copy template to target
    if (!copy($templatePath, $targetPath)) return false;

    $zip2 = new ZipArchive();
    if ($zip2->open($targetPath) !== true) return false;
    $zip2->deleteName('word/document.xml');
    if (!$zip2->addFromString('word/document.xml', $modified)) {
        $zip2->close();
        return false;
    }
    $zip2->close();
    return true;
}

function _docx_replace_document_xml(string $documentXml, array $placeholders)
{
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    if (!$dom->loadXML($documentXml)) return false;
    $xpath = new DOMXPath($dom);
    $w = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    $xpath->registerNamespace('w', $w);

    $paras = $xpath->query('//w:body//w:p');
    foreach ($paras as $p) {
        $runNodes = [];
        $rnodes = $xpath->query('.//w:r', $p);
        foreach ($rnodes as $r) {
            $tNodes = $xpath->query('.//w:t', $r);
            $text = '';
            foreach ($tNodes as $t) $text .= $t->nodeValue;
            $runNodes[] = ['r' => $r, 'text' => $text];
        }
        if (empty($runNodes)) continue;

        $combined = '';
        foreach ($runNodes as $rn) $combined .= $rn['text'];

        foreach ($placeholders as $key => $val) {
            $needle = '{{' . $key . '}}';
            $startPos = strpos($combined, $needle);
            while ($startPos !== false) {
                $needleLen = strlen($needle);
                $pos = 0; $startRun = $endRun = null; $startOffset = $endOffset = 0;
                for ($i = 0; $i < count($runNodes); $i++) {
                    $len = strlen($runNodes[$i]['text']);
                    if ($startRun === null && $pos + $len > $startPos) {
                        $startRun = $i; $startOffset = $startPos - $pos;
                    }
                    if ($startRun !== null && $pos + $len >= $startPos + $needleLen) {
                        $endRun = $i; $endOffset = ($startPos + $needleLen) - $pos - 1; break;
                    }
                    $pos += $len;
                }
                if ($startRun === null || $endRun === null) break;

                $startRunText = $runNodes[$startRun]['text'];
                $endRunText = $runNodes[$endRun]['text'];
                $prefix = substr($startRunText, 0, $startOffset);
                $suffix = substr($endRunText, $endOffset + 1);

                $replacement = (string)$val;

                // Update combined
                $combined = substr($combined, 0, $startPos) . $replacement . substr($combined, $startPos + $needleLen);

                // Modify DOM: clear w:t in start run
                $startRnode = $runNodes[$startRun]['r'];
                $tNodesStart = $xpath->query('.//w:t', $startRnode);
                foreach ($tNodesStart as $tn) $tn->parentNode->removeChild($tn);

                $segments = explode("\n", $replacement);
                $firstText = $prefix . array_shift($segments);
                $tNew = $dom->createElementNS($w, 'w:t', $firstText);
                if (preg_match('/^\s|\s$/' , $firstText)) {
                    $tNew->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                }
                $startRnode->appendChild($tNew);

                $rPr = null;
                $rPrNode = $xpath->query('.//w:rPr', $startRnode);
                if ($rPrNode->length) $rPr = $rPrNode->item(0);

                $insertAfter = $startRnode;
                foreach ($segments as $seg) {
                    $newR = $dom->createElementNS($w, 'w:r');
                    if ($rPr) $newR->appendChild($rPr->cloneNode(true));
                    $br = $dom->createElementNS($w, 'w:br');
                    $newR->appendChild($br);
                    $tSeg = $dom->createElementNS($w, 'w:t', $seg);
                    if (preg_match('/^\s|\s$/' , $seg)) $tSeg->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                    $newR->appendChild($tSeg);
                    if ($insertAfter->nextSibling) {
                        $insertAfter->parentNode->insertBefore($newR, $insertAfter->nextSibling);
                    } else {
                        $insertAfter->parentNode->appendChild($newR);
                    }
                    $insertAfter = $newR;
                }

                if ($suffix !== '') {
                    $suffixR = $dom->createElementNS($w, 'w:r');
                    if ($rPr) $suffixR->appendChild($rPr->cloneNode(true));
                    $tSuffix = $dom->createElementNS($w, 'w:t', $suffix);
                    if (preg_match('/^\s|\s$/' , $suffix)) $tSuffix->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                    $suffixR->appendChild($tSuffix);
                    if ($insertAfter->nextSibling) {
                        $insertAfter->parentNode->insertBefore($suffixR, $insertAfter->nextSibling);
                    } else {
                        $insertAfter->parentNode->appendChild($suffixR);
                    }
                    $insertAfter = $suffixR;
                }

                // Remove intermediate runs
                for ($j = $startRun + 1; $j <= $endRun; $j++) {
                    $rnode = $runNodes[$j]['r'];
                    if ($rnode->parentNode) $rnode->parentNode->removeChild($rnode);
                }

                // Rebuild runNodes and combined
                $runNodes = [];
                $rnodes2 = $xpath->query('.//w:r', $p);
                foreach ($rnodes2 as $r2) {
                    $tNodes2 = $xpath->query('.//w:t', $r2);
                    $text2 = '';
                    foreach ($tNodes2 as $t2) $text2 .= $t2->nodeValue;
                    $runNodes[] = ['r' => $r2, 'text' => $text2];
                }
                $combined = '';
                foreach ($runNodes as $rn2) $combined .= $rn2['text'];

                $startPos = strpos($combined, $needle, $startPos + strlen($replacement));
            }
        }
    }

    return $dom->saveXML();
}

?>